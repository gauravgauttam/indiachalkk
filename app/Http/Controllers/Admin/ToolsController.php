<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotFoundLog;
use App\Models\Post;
use App\Models\Redirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

/** SEO housekeeping: missed URLs, content plan, cache. */
class ToolsController extends Controller
{
    public function index()
    {
        return view('admin.tools', [
            'missing' => NotFoundLog::orderByDesc('hits')->paginate(40),
            'tiers' => Post::selectRaw('content_tier, count(*) as c')->groupBy('content_tier')->pluck('c', 'content_tier'),
            'redirectCount' => Redirect::count(),
            'imported' => Post::whereNotNull('wp_id')->count(),
        ]);
    }

    public function mapMissing(Request $request, NotFoundLog $log)
    {
        $data = $request->validate(['to_path' => 'required|string|max:255']);
        Redirect::updateOrCreate(['from_path' => Redirect::normalise($log->path)], ['to_path' => $data['to_path'], 'status_code' => 301]);
        $log->delete();

        return back()->with('status', 'Redirect added. '.$log->path.' now goes to '.$data['to_path'].'.');
    }

    public function ignoreMissing(NotFoundLog $log)
    {
        $log->delete();

        return back()->with('status', 'Removed from the list.');
    }

    public function clearCache()
    {
        Cache::flush();
        Artisan::call('view:clear');

        return back()->with('status', 'Caches cleared. The sitemap and llms.txt rebuild on the next visit.');
    }
}
