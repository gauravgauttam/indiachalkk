<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Redirect;
use App\Support\AdminResources;
use Illuminate\Database\Eloquent\Model;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Generic list / create / edit / delete for every section in AdminResources. */
class ResourceController extends Controller
{
    private function resource(Request $request, string $key): array
    {
        $r = AdminResources::get($key);
        if (! empty($r['full']) && ! $request->user()->isAdmin()) {
            abort(403, 'Only administrators can open this section.');
        }

        return $r;
    }

    public function index(Request $request, string $resource)
    {
        $r = $this->resource($request, $resource);
        /** @var Model $model */
        $model = new $r['model'];
        $q = $model->newQuery()->with($r['with'] ?? []);

        if ($term = trim((string) $request->query('q'))) {
            $q->where(function ($w) use ($r, $term) {
                foreach ($r['search'] as $col) {
                    $w->orWhere($col, 'like', "%{$term}%");
                }
            });
        }
        foreach ($r['filters'] ?? [] as $col => $opts) {
            if ($request->filled($col) && array_key_exists($request->query($col), $opts)) {
                $q->where($col, $request->query($col));
            }
        }
        [$col, $dir] = $r['order'];
        $items = $q->orderBy($col, $dir)->orderByDesc('id')->paginate(30)->withQueryString();

        return view('admin.resources.index', ['r' => $r, 'items' => $items]);
    }

    public function create(Request $request, string $resource)
    {
        $r = $this->resource($request, $resource);

        return view('admin.resources.form', ['r' => $r, 'item' => new $r['model']]);
    }

    public function store(Request $request, string $resource)
    {
        $r = $this->resource($request, $resource);
        $item = new $r['model'];
        $this->save($request, $r, $item);

        return redirect()->route('admin.resources.edit', [$resource, $item->getKey()])->with('status', ucfirst($r['singular']).' created.');
    }

    public function edit(Request $request, string $resource, int $id)
    {
        $r = $this->resource($request, $resource);
        $item = $r['model']::findOrFail($id);

        return view('admin.resources.form', ['r' => $r, 'item' => $item]);
    }

    public function update(Request $request, string $resource, int $id)
    {
        $r = $this->resource($request, $resource);
        $item = $r['model']::findOrFail($id);
        $this->save($request, $r, $item);

        return back()->with('status', 'Changes saved.');
    }

    public function destroy(Request $request, string $resource, int $id)
    {
        $r = $this->resource($request, $resource);
        $item = $r['model']::findOrFail($id);
        if ($resource === 'users' && $item->getKey() === $request->user()->getKey()) {
            return back()->with('error', 'You cannot delete your own account while signed in.');
        }
        // Retiring a published post? Keep its URL alive by sending it to the journal.
        if ($item instanceof Post && $item->status === 'published') {
            Redirect::updateOrCreate(['from_path' => Redirect::normalise('/'.$item->slug)], ['to_path' => route('journal.index', [], false), 'status_code' => 301]);
        }
        $item->delete();
        $this->flushCaches();

        return redirect()->route('admin.resources.index', $resource)->with('status', ucfirst($r['singular']).' deleted.');
    }

    private function save(Request $request, array $r, Model $item): void
    {
        $rules = [];
        $table = $item->getTable();
        foreach ($r['fields'] as $f) {
            $name = $f['name'];
            if ($f['type'] === 'seo' || $f['type'] === 'multiselect' && ! empty($f['relation'])) {
                continue;
            }
            $rule = $f['rules'] ?? 'nullable';
            if ($f['type'] === 'slug') {
                $rule = ['nullable', 'max:190', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique($table, $name)->ignore($item->getKey())];
                if ($table === 'posts' || $table === 'pages') {
                    $rule[] = Rule::notIn(config('indiachalk.reserved_slugs'));
                }
            }
            if ($name === 'email' && $table === 'users') {
                $rule = ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($item->getKey())];
            }
            if ($f['type'] === 'password') {
                $rule = [$item->exists ? 'nullable' : 'required', 'string', 'min:10'];
            }
            $rules[$name] = $rule;
        }
        $request->validate($rules, ['slug.regex' => 'Use lowercase letters, numbers and hyphens only, e.g. royal-heart-of-india.']);

        $oldSlug = $item->slug ?? null;
        $sync = [];

        foreach ($r['fields'] as $f) {
            $name = $f['name'];
            if (! empty($f['readonly'])) {
                continue;
            }
            switch ($f['type']) {
                case 'seo':
                    foreach (['seo_title', 'meta_description', 'og_image', 'canonical_url'] as $col) {
                        $item->{$col} = $request->input($col) ?: null;
                    }
                    $item->noindex = $request->boolean('noindex');
                    break;
                case 'toggle':
                    $item->{$name} = $request->boolean($name);
                    break;
                case 'slug':
                    $item->{$name} = $request->input($name) ?: Str::slug((string) $request->input($f['from']));
                    break;
                case 'lines':
                    $item->{$name} = array_values(array_filter(array_map('trim', preg_split('/\r\n|\n/', (string) $request->input($name)))));
                    break;
                case 'gallery':
                    $item->{$name} = array_values(array_filter((array) $request->input($name, [])));
                    break;
                case 'repeater':
                    $rows = collect($request->input($name, []))->filter(fn ($row) => is_array($row) && array_filter($row, fn ($v) => $v !== null && $v !== '' && $v !== []))->map(function ($row) use ($f) {
                        foreach ($f['fields'] as $sub) {
                            if ($sub['type'] === 'number' || $sub['type'] === 'select' && ! empty($sub['model'])) {
                                $row[$sub['name']] = isset($row[$sub['name']]) && $row[$sub['name']] !== '' ? (int) $row[$sub['name']] : null;
                            }
                            if ($sub['type'] === 'editor' && isset($row[$sub['name']])) {
                                $row[$sub['name']] = HtmlSanitizer::clean($row[$sub['name']]);
                            }
                            if ($sub['type'] === 'multiselect') {
                                $row[$sub['name']] = array_map('intval', (array) ($row[$sub['name']] ?? []));
                            }
                        }

                        return $row;
                    })->values()->all();
                    $item->{$name} = $rows;
                    break;
                case 'multiselect':
                    if (! empty($f['relation'])) {
                        $sync[$f['relation']] = array_map('intval', (array) $request->input($name, []));
                    }
                    break;
                case 'password':
                    if ($request->filled($name)) {
                        $item->{$name} = Hash::make($request->input($name));
                    }
                    break;
                case 'number':
                    $item->{$name} = $request->filled($name) ? $request->input($name) : ($f['default'] ?? null);
                    break;
                case 'select':
                    $v = $request->input($name);
                    $item->{$name} = ($v === '' || $v === null) ? (isset($f['model']) ? null : ($f['default'] ?? null)) : $v;
                    break;
                case 'editor':
                    $item->{$name} = HtmlSanitizer::clean($request->input($name));
                    break;
                default:
                    $item->{$name} = $request->input($name);
            }
        }

        if ($item instanceof Post) {
            if ($item->status === 'published' && ! $item->published_at) {
                $item->published_at = now();
            }
            if ($item->isDirty('body') && $item->exists) {
                $item->content_updated_at = now();
            }
            $item->author_id ??= $request->user()->id;
        }

        $item->save();

        foreach ($sync as $relation => $ids) {
            $item->{$relation}()->sync($ids);
        }

        // Slug changed on a public record: keep the old URL working.
        if ($oldSlug && $item->slug && $oldSlug !== $item->slug && method_exists($item, 'url')) {
            $oldUrl = str_replace('/'.$item->slug, '/'.$oldSlug, parse_url($item->url(), PHP_URL_PATH));
            Redirect::updateOrCreate(['from_path' => Redirect::normalise($oldUrl)], ['to_path' => parse_url($item->url(), PHP_URL_PATH), 'status_code' => 301]);
        }

        $this->flushCaches();
    }

    private function flushCaches(): void
    {
        foreach (['sitemap.xml', 'llms.txt', 'content.link-targets', 'nav.themes', 'nav.footer-pages', 'nav.regions', 'nav.journeys', 'footer.affiliations', 'redirects.map'] as $key) {
            Cache::forget($key);
        }
    }

    /** Options for select fields that point at another model. */
    public static function options(array $f): array
    {
        if (isset($f['options'])) {
            return $f['options'];
        }
        $display = $f['display'] ?? 'name';

        return $f['model']::query()->orderBy($display)->pluck($display, 'id')->all();
    }

    /** Read a (possibly nested "relation.column") value for the list table. */
    public static function cell(Model $item, string $col): mixed
    {
        return Arr::get($item->toArray(), Str::snake($col)) ?? data_get($item, $col);
    }
}
