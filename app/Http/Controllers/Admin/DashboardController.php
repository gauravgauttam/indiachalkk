<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Experience;
use App\Models\Itinerary;
use App\Models\Lead;
use App\Models\NotFoundLog;
use App\Models\Post;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $since = now()->subDays(30);

        $byDay = Lead::where('created_at', '>=', now()->subDays(13)->startOfDay())->get(['created_at'])
            ->groupBy(fn ($l) => $l->created_at->format('Y-m-d'))->map->count();
        $chart = collect(range(13, 0))->map(fn ($d) => [
            'label' => now()->subDays($d)->format('j M'),
            'count' => $byDay->get(now()->subDays($d)->format('Y-m-d'), 0),
        ]);

        return view('admin.dashboard', [
            'newLeads' => Lead::where('status', 'new')->count(),
            'leads30' => Lead::where('created_at', '>=', $since)->count(),
            'won30' => Lead::where('status', 'won')->where('updated_at', '>=', $since)->count(),
            'byHeard' => Lead::where('created_at', '>=', $since)->whereNotNull('heard_about')->selectRaw('heard_about, count(*) as c')->groupBy('heard_about')->orderByDesc('c')->pluck('c', 'heard_about'),
            'byType' => Lead::where('created_at', '>=', $since)->selectRaw('type, count(*) as c')->groupBy('type')->pluck('c', 'type'),
            'recent' => Lead::latest()->take(8)->get(),
            'chart' => $chart,
            'counts' => [
                'Journeys' => Itinerary::count(),
                'Experiences' => Experience::count(),
                'Published posts' => Post::published()->count(),
                'Drafts' => Post::where('status', 'draft')->count(),
            ],
            'refresh' => Post::where('content_tier', 'refresh')->count(),
            'topPosts' => Post::published()->orderByDesc('views')->take(5)->get(['id', 'title', 'slug', 'views']),
            'missing' => NotFoundLog::orderByDesc('hits')->take(5)->get(),
        ]);
    }
}
