<?php

namespace App\Providers;

use App\Models\Page;
use App\Models\Theme;
use App\Services\Seo;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Seo::class);
    }

    public function boot(): void
    {
        Paginator::defaultView('partials.pagination');

        View::composer(['layouts.site', 'partials.*'], function ($view) {
            $view->with('seo', app(Seo::class));
            $view->with('navThemes', Cache::remember('nav.themes', 600, fn () => Schema::hasTable('themes')
                ? Theme::orderBy('sort')->get(['name', 'slug', 'color']) : collect()));
            $view->with('navRegions', Cache::remember('nav.regions', 600, fn () => Schema::hasTable('regions')
                ? \App\Models\Region::with('destinations:id,region_id,name,slug')->has('destinations')->orderBy('sort')->get() : collect()));
            $view->with('navJourneys', Cache::remember('nav.journeys', 600, fn () => Schema::hasTable('itineraries')
                ? \App\Models\Itinerary::published()->where('is_classic', true)->orderBy('sort')->get(['id', 'title', 'slug', 'nights']) : collect()));
            $view->with('footerPages', Cache::remember('nav.footer-pages', 600, fn () => Schema::hasTable('pages')
                ? Page::where('show_in_footer', true)->where('status', 'published')->orderBy('title')->get(['title', 'slug']) : collect()));
        });
    }
}
