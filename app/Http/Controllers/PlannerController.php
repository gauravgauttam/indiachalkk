<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Experience;
use App\Models\Itinerary;
use App\Models\Region;
use Illuminate\Http\Request;

/** The "Chalk your trip" builder: start blank or from a classic, then reshape. */
class PlannerController extends Controller
{
    public function show(Request $request)
    {
        $start = $request->query('from') ? Itinerary::published()->where('slug', $request->query('from'))->first() : null;
        $withExperience = $request->query('add') ? Experience::published()->where('slug', $request->query('add'))->first() : null;

        $this->seo()->set(
            setting('seo_planner_title', 'Plan your India trip: build your own itinerary'),
            setting('seo_planner_description', 'Pick places, set the nights, add handpicked experiences and send it to our team. A draft itinerary with a clear price comes back within 48 hours.'),
            null,
            route('planner'),
            $request->hasAny(['from', 'add']) // personalised starting points: one indexable builder page only
        )->breadcrumbs(['Home' => url('/'), 'Plan your trip' => null]);

        $regions = Region::orderBy('sort')->get(['id', 'name', 'color']);
        $destinations = Destination::where('in_builder', true)->orderBy('sort')->orderBy('name')->get();
        $experiences = Experience::published()->where('in_builder', true)->orderBy('sort')->get();

        $catalogue = [
            'regions' => $regions->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'color' => $r->color])->values(),
            'destinations' => $destinations->map(fn ($d) => [
                'id' => $d->id,
                'name' => $d->name,
                'region_id' => $d->region_id,
                'tagline' => $d->tagline,
                'nights' => $d->suggested_nights,
                'image' => img($d->hero_image),
            ])->values(),
            'experiences' => $experiences->map(fn ($e) => [
                'id' => $e->id,
                'title' => $e->title,
                'destination_id' => $e->destination_id,
                'duration' => $e->duration,
                'host' => $e->host_name ?: $e->host_role,
                'image' => img($e->hero_image),
            ])->values(),
            'classics' => Itinerary::published()->where('is_classic', true)->orderBy('sort')->get()->map(fn ($i) => [
                'slug' => $i->slug,
                'title' => $i->title,
                'nights' => $i->nights,
                'route' => $i->route,
                'plan' => $i->builderPlan(),
            ])->values(),
        ];

        $initial = $start?->builderPlan() ?? [];
        if ($withExperience && $withExperience->destination_id) {
            $initial[] = ['destination_id' => $withExperience->destination_id, 'nights' => $withExperience->destination?->suggested_nights ?? 2, 'experience_ids' => [$withExperience->id]];
        }

        return view('pages.planner', [
            'catalogue' => $catalogue,
            'initial' => $initial,
            'startFrom' => $start,
        ]);
    }
}
