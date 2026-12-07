<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Experience;
use App\Models\Itinerary;
use App\Models\Region;
use App\Models\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class ExperienceController extends Controller
{
    /** All experiences, filterable by interest, region and city (checkboxes, combinable). */
    public function index(Request $request)
    {
        // Old single-theme links (?theme=x) go to the theme's own page.
        if (is_string($request->query('theme')) && ! $request->hasAny(['region', 'destination', 'sort'])) {
            return redirect()->route('experiences.theme', $request->query('theme'), 301);
        }

        $this->seo()->set(
            setting('seo_experiences_title', 'Experiences in India: crafts, food and wildlife'),
            setting('seo_experiences_description', 'Hosted experiences across India: block printing with a master craftsman, a tiger safari with a naturalist, dawn on the Ganges. Add any of them to a private journey.'),
            null,
            route('experiences.index'),
            $request->hasAny(['theme', 'region', 'destination', 'sort']) // filtered views are not indexed
        )->breadcrumbs(['Home' => url('/'), 'Experiences' => null]);

        return view('pages.experiences.index', $this->listing($request) + ['theme' => null]);
    }

    /** Landing page for one interest, e.g. /experiences/theme/crafts-and-artisans */
    public function theme(Request $request, string $slug)
    {
        $theme = Theme::where('slug', $slug)->firstOrFail();
        $data = $this->listing($request, $theme);
        $count = $data['experiences']->count();

        $this->seo()->set(
            $theme->seoTitle(),
            $theme->meta_description ?: $theme->tagline.'. '.$count.' hosted '.str($theme->name)->lower().' experiences across India, to add to any private journey.',
            $theme->seoImage(),
            route('experiences.theme', $theme->slug),
            $request->hasAny(['region', 'destination', 'sort'])
        )->breadcrumbs(['Home' => url('/'), 'Experiences' => route('experiences.index'), $theme->name => null]);

        // Journeys that include at least one experience with this interest.
        $expIds = Experience::published()->where('theme_id', $theme->id)->pluck('id')->map('intval');
        $journeys = Itinerary::published()->orderBy('sort')->get()->filter(
            fn ($j) => $j->theme_id === $theme->id || collect($j->days ?? [])->pluck('experience_ids')->flatten()->map('intval')->intersect($expIds)->isNotEmpty()
        )->take(3);

        return view('pages.experiences.index', $data + [
            'theme' => $theme,
            'journeys' => $journeys,
            'otherThemes' => Theme::whereKeyNot($theme->id)->orderBy('sort')->get(),
        ]);
    }

    private function listing(Request $request, ?Theme $theme = null): array
    {
        $chosen = [
            'theme' => $theme ? [$theme->slug] : array_values(array_filter(Arr::wrap($request->query('theme')))),
            'region' => array_values(array_filter(Arr::wrap($request->query('region')))),
            'destination' => array_values(array_filter(Arr::wrap($request->query('destination')))),
        ];
        $sort = in_array($request->query('sort'), ['az', 'za', 'newest'], true) ? $request->query('sort') : 'recommended';

        $q = Experience::published()->with('destination.region', 'theme')
            ->when($chosen['theme'], fn ($q) => $q->whereHas('theme', fn ($t) => $t->whereIn('slug', $chosen['theme'])))
            ->when($chosen['region'], fn ($q) => $q->whereHas('destination.region', fn ($r) => $r->whereIn('slug', $chosen['region'])))
            ->when($chosen['destination'], fn ($q) => $q->whereHas('destination', fn ($d) => $d->whereIn('slug', $chosen['destination'])));

        match ($sort) {
            'az' => $q->orderBy('title'),
            'za' => $q->orderByDesc('title'),
            'newest' => $q->latest(),
            default => $q->orderByDesc('is_signature')->orderBy('sort'),
        };

        return [
            'experiences' => $q->get(),
            'themes' => Theme::withCount(['experiences'])->orderBy('sort')->get(),
            'regions' => Region::has('destinations.experiences')->orderBy('sort')->get(),
            'destinations' => Destination::has('experiences')->with('region')->orderBy('name')->get(),
            'chosen' => $chosen,
            'sort' => $sort,
            'filterCount' => count($chosen['region']) + count($chosen['destination']) + ($theme ? 0 : count($chosen['theme'])),
        ];
    }

    public function show(string $slug)
    {
        $experience = Experience::published()->with('destination.region', 'theme')->where('slug', $slug)->firstOrFail();

        $crumbs = ['Home' => url('/'), 'Experiences' => route('experiences.index')];
        if ($experience->theme) {
            $crumbs[$experience->theme->name] = route('experiences.theme', $experience->theme->slug);
        }
        $crumbs[$experience->title] = null;

        $this->seo()->forModel($experience, $experience->url())
            ->breadcrumbs($crumbs)
            ->schema(array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'TouristAttraction',
                'name' => $experience->title,
                'description' => $experience->seoDescription(),
                'image' => $experience->seoImage(),
                'url' => $experience->url(),
                'touristType' => $experience->theme?->name,
                'isAccessibleForFree' => false,
                'address' => $experience->destination ? ['@type' => 'PostalAddress', 'addressLocality' => $experience->destination->name, 'addressCountry' => 'IN'] : null,
            ]));

        $more = Experience::published()->with('destination.region', 'theme')->whereKeyNot($experience->id)
            ->where(fn ($q) => $q->where('destination_id', $experience->destination_id)->orWhere('theme_id', $experience->theme_id))
            ->take(3)->get();

        $journeys = $experience->destination?->itineraries()->take(2) ?? collect();

        return view('pages.experiences.show', compact('experience', 'more', 'journeys'));
    }
}
