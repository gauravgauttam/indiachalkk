<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Region;

class DestinationController extends Controller
{
    public function index()
    {
        $this->seo()->set(
            setting('seo_destinations_title', 'Destinations across India'),
            setting('seo_destinations_description', 'From the palaces of Rajasthan to the backwaters of Kerala: where India Chalk travels, region by region.'),
            null,
            route('destinations.index')
        )->breadcrumbs(['Home' => url('/'), 'Destinations' => null]);

        return view('pages.destinations.index', [
            'regions' => Region::with(['destinations' => fn ($q) => $q->withCount('experiences')])->orderBy('sort')->get(),
        ]);
    }

    public function show(string $slug)
    {
        $destination = Destination::with('region')->where('slug', $slug)->firstOrFail();

        $this->seo()->forModel($destination, $destination->url())
            ->breadcrumbs(['Home' => url('/'), 'Destinations' => route('destinations.index'), $destination->name => null])
            ->schema(array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'TouristDestination',
                'name' => $destination->name,
                'description' => $destination->seoDescription(),
                'image' => $destination->seoImage(),
                'url' => $destination->url(),
                'geo' => $destination->lat ? ['@type' => 'GeoCoordinates', 'latitude' => $destination->lat, 'longitude' => $destination->lng] : null,
                'containedInPlace' => ['@type' => 'Country', 'name' => 'India'],
            ]));

        return view('pages.destinations.show', [
            'destination' => $destination,
            'experiences' => $destination->experiences()->with('theme')->get(),
            'journeys' => $destination->itineraries()->take(3),
            'posts' => $destination->posts()->latest('published_at')->take(3)->get(),
            'nearby' => Destination::where('region_id', $destination->region_id)->whereKeyNot($destination->id)->orderBy('sort')->take(4)->get(),
        ]);
    }
}
