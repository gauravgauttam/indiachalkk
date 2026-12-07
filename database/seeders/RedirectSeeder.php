<?php

namespace Database\Seeders;

use App\Models\Redirect;
use Illuminate\Database\Seeder;

/**
 * 301 map for the old WordPress structure (from the site audit, Nov 2026).
 * Blog posts need no redirect: they keep their exact root-level slugs.
 */
class RedirectSeeder extends Seeder
{
    public function run(): void
    {
        $map = [
            // Listing pages
            '/all-blogs' => '/journal',
            '/blog' => '/journal',
            '/blog-2' => '/journal',
            '/packages/itinerary' => '/journeys',
            '/category/blog' => '/journal',
            '/category/travel' => '/journal/category/places',
            '/category/travel-stories' => '/journal/category/travel-stories',

            // Old itineraries and experiences (Madrid museum products were template content from another country)
            '/itinerary/the-royal-heart-of-india' => '/journeys/the-royal-heart-of-india',
            '/itinerary/the-royal-heart-of-india-copy' => '/journeys', // template copy (Morocco content), removed
            '/itinerary/the-royal-heart-of-india-copy-copy' => '/journeys', // template copy (Morocco content), removed
            '/experience/block-printing-sanganeri-experience-with-raj-kumar-pandey' => '/experiences/sanganeri-block-printing-with-raj-kumar-pandey',
            '/experience/museo-nacional-thyssen-bornemisza-skip-the-line-tickets-with-audio-guide' => '/experiences',
            '/experience/tickets-to-reina-sofia-museum-madrids-iconic-modern-art-museum' => '/experiences',
            '/types/craft' => '/experiences/theme/crafts-and-artisans',
            '/types/painting' => '/experiences/theme/crafts-and-artisans',
            '/types/art' => '/experiences/theme/crafts-and-artisans',

            // Leftover WordPress / WooCommerce pages
            '/home' => '/',
            '/home-2' => '/',
            '/home22' => '/',
            '/home-latest' => '/',
            '/coming-soon' => '/',
            '/package-1' => '/journeys',
            '/package-2' => '/journeys',
            '/package-3' => '/journeys',
            '/package-4' => '/journeys',
            '/shop' => '/journeys',
            '/cart' => '/plan-your-trip',
            '/checkout' => '/plan-your-trip',
            '/my-account' => '/contact-us',
            '/submit' => '/contact-us',
            '/team' => '/about-us',
            '/feed/rss' => '/feed',

            // Duplicate post with a WordPress "-2" suffix
            '/top-5-bizarre-temples-in-india-2' => '/top-5-bizarre-temples-in-india',
        ];

        foreach ($map as $from => $to) {
            Redirect::updateOrCreate(['from_path' => Redirect::normalise($from)], ['to_path' => $to, 'status_code' => 301]);
        }
    }
}
