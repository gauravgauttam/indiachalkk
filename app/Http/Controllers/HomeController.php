<?php

namespace App\Http\Controllers;

use App\Models\Affiliation;
use App\Models\Itinerary;
use App\Models\Post;
use App\Models\Testimonial;
use App\Models\Theme;

class HomeController extends Controller
{
    public function index()
    {
        $this->seo()->set(
            setting('seo_home_title', 'India Chalk | Private Experiential Tours of India'),
            setting('seo_default_description'),
            asset('images/brand/icon-512.png'),
            url('/')
        )->schema([
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => setting('site_name', 'India Chalk'),
            'url' => url('/'),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => route('journal.index').'?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ]);

        return view('pages.home', [
            'classics' => Itinerary::published()->where('is_classic', true)->orderBy('sort')->take(5)->get(),
            'themes' => Theme::withCount('experiences')->orderBy('sort')->get(),
            'testimonials' => Testimonial::where('is_featured', true)->orderBy('sort')->take(3)->get(),
            'affiliations' => Affiliation::orderBy('sort')->get(),
            'posts' => Post::published()->with('category')->orderByDesc('is_featured')->latest('published_at')->take(3)->get(),
        ]);
    }
}
