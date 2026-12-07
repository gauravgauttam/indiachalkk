<?php

namespace App\Http\Controllers;

use App\Models\Experience;
use App\Models\Itinerary;
use App\Models\Region;
use App\Models\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class JourneyController extends Controller
{
    public const LENGTHS = ['short' => 'Under 10 days', 'medium' => '10 to 13 days', 'long' => '14 days or more'];

    public function index(Request $request)
    {
        $chosen = [
            'length' => array_values(array_intersect(Arr::wrap($request->query('length')), array_keys(self::LENGTHS))),
            'region' => array_values(array_filter(Arr::wrap($request->query('region')))),
            'theme' => array_values(array_filter(Arr::wrap($request->query('theme')))),
            'for' => $request->query('for') === 'first-time' ? 'first-time' : null,
        ];
        $sort = in_array($request->query('sort'), ['shortest', 'longest'], true) ? $request->query('sort') : 'recommended';

        $all = Itinerary::published()->with('theme')->orderByDesc('is_classic')->orderBy('sort')->get();
        $meta = $all->mapWithKeys(fn (Itinerary $j) => [$j->id => $this->facets($j)]);

        $journeys = $all->filter(function (Itinerary $j) use ($chosen, $meta) {
            $days = $j->days_count();
            $f = $meta[$j->id];
            if ($chosen['length'] && ! collect($chosen['length'])->contains(fn ($l) => ($l === 'short' && $days < 10) || ($l === 'medium' && $days >= 10 && $days <= 13) || ($l === 'long' && $days >= 14))) {
                return false;
            }
            if ($chosen['region'] && ! array_intersect($chosen['region'], $f['regions'])) {
                return false;
            }
            if ($chosen['theme'] && ! array_intersect($chosen['theme'], $f['themes'])) {
                return false;
            }
            if ($chosen['for'] && ! str_contains(strtolower((string) $j->ideal_for), 'first')) {
                return false;
            }

            return true;
        });

        $journeys = match ($sort) {
            'shortest' => $journeys->sortBy('nights'),
            'longest' => $journeys->sortByDesc('nights'),
            default => $journeys,
        };

        $filtered = $chosen['length'] || $chosen['region'] || $chosen['theme'] || $chosen['for'];
        $this->seo()->set(
            setting('seo_journeys_title', 'Private India tours and signature journeys'),
            setting('seo_journeys_description', 'Five signature journeys across India, from the Golden Triangle to Rajasthan, Varanasi, Hampi and Kerala. Private car, local guides, and every day can be changed.'),
            null,
            route('journeys.index'),
            $filtered || $sort !== 'recommended'
        )->breadcrumbs(['Home' => url('/'), 'Journeys' => null]);

        $usedRegions = $meta->pluck('regions')->flatten()->unique()->all();
        $usedThemes = $meta->pluck('themes')->flatten()->unique()->all();

        return view('pages.journeys.index', [
            'journeys' => $journeys->values(),
            'lengths' => self::LENGTHS,
            'regions' => Region::whereIn('slug', $usedRegions)->orderBy('sort')->get(),
            'themes' => Theme::whereIn('slug', $usedThemes)->orderBy('sort')->get(),
            'chosen' => $chosen,
            'sort' => $sort,
            'filterCount' => count($chosen['length']) + count($chosen['region']) + count($chosen['theme']) + ($chosen['for'] ? 1 : 0),
        ]);
    }

    /** Regions a journey passes through and interests its experiences cover (slugs). */
    private function facets(Itinerary $j): array
    {
        $stops = $j->stops();
        $themes = $stops->pluck('experiences')->flatten()->filter()->pluck('theme_id')->filter()->unique();
        $themeSlugs = Theme::whereIn('id', $themes->push($j->theme_id)->filter())->pluck('slug')->all();

        return [
            'regions' => $stops->pluck('destination')->filter()->pluck('region')->filter()->pluck('slug')->unique()->values()->all(),
            'themes' => $themeSlugs,
        ];
    }

    public function show(string $slug)
    {
        $journey = Itinerary::published()->with('theme')->where('slug', $slug)->firstOrFail();
        $stops = $journey->stops();

        $this->seo()->forModel($journey, $journey->url())
            ->breadcrumbs(['Home' => url('/'), 'Journeys' => route('journeys.index'), $journey->title => null])
            ->schema(array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'TouristTrip',
                'name' => $journey->title,
                'description' => $journey->seoDescription(),
                'image' => $journey->seoImage(),
                'url' => $journey->url(),
                'touristType' => $journey->ideal_for,
                'provider' => ['@id' => url('/').'#organization'],
                'itinerary' => [
                    '@type' => 'ItemList',
                    'numberOfItems' => $stops->count(),
                    'itemListElement' => $stops->values()->map(fn ($s, $i) => [
                        '@type' => 'ListItem',
                        'position' => $i + 1,
                        'name' => 'Day '.$s['day_from'].': '.($s['title'] ?? ''),
                        'item' => array_filter([
                            '@type' => 'TouristDestination',
                            'name' => $s['destination']?->name ?? ($s['title'] ?? ''),
                            'url' => $s['destination']?->url(),
                        ]),
                    ])->all(),
                ],
                'offers' => $journey->price_from ? [
                    '@type' => 'Offer', 'price' => $journey->price_from, 'priceCurrency' => 'USD',
                    'availability' => 'https://schema.org/InStock', 'url' => $journey->url(),
                ] : null,
            ]));

        // "Enhance your journey": experiences in the places this journey visits that aren't already in it.
        $inJourney = $stops->pluck('experiences')->flatten()->filter()->pluck('id');
        $enhance = Experience::published()->with('destination.region', 'theme')
            ->whereIn('destination_id', $stops->pluck('destination')->filter()->pluck('id')->unique())
            ->whereNotIn('id', $inJourney)
            ->orderByDesc('is_signature')->orderBy('sort')->take(6)->get();

        $others = Itinerary::published()->whereKeyNot($journey->id)->orderByDesc('is_classic')->orderBy('sort')->take(3)->get();

        return view('pages.journeys.show', compact('journey', 'stops', 'others', 'enhance'));
    }
}
