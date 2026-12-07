<?php

namespace App\Support;

use App\Models;

/**
 * Every content section of the admin is described here once; the generic
 * ResourceController builds the list, the form, validation and saving from it.
 * To add a field: add it to the migration, then add it to 'fields' below.
 *
 * Field types: text, slug, textarea, editor (CKEditor), image, gallery, number,
 * toggle, select, multiselect (belongsToMany), datetime, color, lines (array
 * edited one item per line), repeater (array of rows with sub-fields), seo.
 */
class AdminResources
{
    public static function all(): array
    {
        $seo = ['name' => 'seo', 'type' => 'seo', 'label' => 'Search & sharing'];
        $status = ['name' => 'status', 'type' => 'select', 'label' => 'Status', 'options' => ['published' => 'Published', 'draft' => 'Draft'], 'default' => 'published', 'side' => true];

        return [
            'itineraries' => [
                'model' => Models\Itinerary::class, 'label' => 'Journeys', 'singular' => 'journey', 'group' => 'Travel',
                'icon' => 'route', 'search' => ['title', 'route'], 'order' => ['sort', 'asc'],
                'view' => fn ($m) => $m->url(),
                'columns' => ['title' => 'Journey', 'nights' => 'Nights', 'route' => 'Route', 'is_classic' => 'Classic', 'status' => 'Status'],
                'fields' => [
                    ['name' => 'title', 'type' => 'text', 'label' => 'Title', 'rules' => 'required|max:190'],
                    ['name' => 'slug', 'type' => 'slug', 'from' => 'title', 'label' => 'URL slug', 'prefix' => '/journeys/'],
                    ['name' => 'tagline', 'type' => 'text', 'label' => 'One-line promise', 'help' => 'Shown under the title. Keep it under 90 characters.'],
                    ['name' => 'summary', 'type' => 'textarea', 'label' => 'Card summary', 'rows' => 3],
                    ['name' => 'overview', 'type' => 'editor', 'label' => 'Overview'],
                    ['name' => 'days', 'type' => 'repeater', 'label' => 'Day by day', 'add' => 'Add a day',
                        'help' => 'One row per day. Set Nights to 1 for an overnight, 0 for the departure day. Day numbers are worked out automatically, and the trip builder joins consecutive days in one place into a single stop.',
                        'fields' => [
                            ['name' => 'title', 'type' => 'text', 'label' => 'Day title', 'help' => 'e.g. The Taj Mahal at sunrise'],
                            ['name' => 'destination_id', 'type' => 'select', 'label' => 'Overnight in', 'model' => Models\Destination::class, 'display' => 'name'],
                            ['name' => 'nights', 'type' => 'number', 'label' => 'Nights', 'default' => 1],
                            ['name' => 'experience_ids', 'type' => 'multiselect', 'label' => 'Experiences', 'model' => Models\Experience::class, 'display' => 'title'],
                            ['name' => 'body', 'type' => 'editor', 'label' => 'What happens here'],
                            ['name' => 'stay', 'type' => 'text', 'label' => 'Where you stay'],
                            ['name' => 'meals', 'type' => 'text', 'label' => 'Meals included'],
                        ]],
                    ['name' => 'highlights', 'type' => 'lines', 'label' => 'Highlights', 'help' => 'One per line.'],
                    ['name' => 'inclusions', 'type' => 'editor', 'label' => 'Included', 'small' => true],
                    ['name' => 'exclusions', 'type' => 'editor', 'label' => 'Not included', 'small' => true],
                    ['name' => 'good_to_know', 'type' => 'lines', 'label' => 'Good to know', 'help' => 'One per line.'],
                    ['name' => 'make_it_yours', 'type' => 'lines', 'label' => 'Make it yours', 'help' => 'One idea per line, e.g. Add Ranthambore for a tiger safari (2 nights)'],
                    ['name' => 'hero_image', 'type' => 'image', 'label' => 'Hero image', 'side' => true],
                    ['name' => 'gallery', 'type' => 'gallery', 'label' => 'Gallery', 'side' => true],
                    $status,
                    ['name' => 'is_classic', 'type' => 'toggle', 'label' => 'Signature journey (home page)', 'side' => true],
                    ['name' => 'is_featured', 'type' => 'toggle', 'label' => 'Feature on home page', 'side' => true],
                    ['name' => 'theme_id', 'type' => 'select', 'label' => 'Theme', 'model' => Models\Theme::class, 'display' => 'name', 'nullable' => true, 'side' => true],
                    ['name' => 'nights', 'type' => 'number', 'label' => 'Total nights', 'side' => true, 'rules' => 'required|integer|min:1|max:60'],
                    ['name' => 'route', 'type' => 'text', 'label' => 'Route line', 'side' => true, 'help' => 'Delhi – Agra – Jaipur'],
                    ['name' => 'best_season', 'type' => 'text', 'label' => 'Best season', 'side' => true],
                    ['name' => 'ideal_for', 'type' => 'text', 'label' => 'Ideal for', 'side' => true],
                    ['name' => 'travel_style', 'type' => 'text', 'label' => 'Travel style', 'side' => true],
                    ['name' => 'pace', 'type' => 'text', 'label' => 'Pace', 'side' => true],
                    ['name' => 'price_from', 'type' => 'number', 'label' => 'From (US$ per person)', 'side' => true, 'help' => 'Public guide price, 2 travellers sharing. Leave empty for "Price on request". Never enter B2B net rates here.'],
                    ['name' => 'price_note', 'type' => 'text', 'label' => 'Price note', 'side' => true, 'help' => 'e.g. Domestic flights quoted separately'],
                    ['name' => 'sort', 'type' => 'number', 'label' => 'Order', 'side' => true, 'default' => 0],
                    $seo,
                ],
            ],

            'experiences' => [
                'model' => Models\Experience::class, 'label' => 'Experiences', 'singular' => 'experience', 'group' => 'Travel',
                'icon' => 'spark', 'search' => ['title', 'host_name'], 'order' => ['sort', 'asc'],
                'view' => fn ($m) => $m->url(), 'with' => ['destination', 'theme'],
                'columns' => ['title' => 'Experience', 'destination.name' => 'Where', 'theme.name' => 'Theme', 'is_signature' => 'Signature', 'status' => 'Status'],
                'fields' => [
                    ['name' => 'title', 'type' => 'text', 'label' => 'Title', 'rules' => 'required|max:190'],
                    ['name' => 'slug', 'type' => 'slug', 'from' => 'title', 'label' => 'URL slug', 'prefix' => '/experiences/'],
                    ['name' => 'tagline', 'type' => 'text', 'label' => 'One-line promise'],
                    ['name' => 'summary', 'type' => 'textarea', 'label' => 'Card summary', 'rows' => 3],
                    ['name' => 'description', 'type' => 'editor', 'label' => 'The experience'],
                    ['name' => 'highlights', 'type' => 'lines', 'label' => 'What you will do', 'help' => 'One per line.'],
                    ['name' => 'inclusions', 'type' => 'editor', 'label' => 'Included', 'small' => true],
                    ['name' => 'host_name', 'type' => 'text', 'label' => 'Host name'],
                    ['name' => 'host_role', 'type' => 'text', 'label' => 'Host role', 'help' => 'e.g. Third-generation chippa printer'],
                    ['name' => 'host_bio', 'type' => 'textarea', 'label' => 'About the host', 'rows' => 4],
                    ['name' => 'hero_image', 'type' => 'image', 'label' => 'Hero image', 'side' => true],
                    ['name' => 'host_image', 'type' => 'image', 'label' => 'Host portrait', 'side' => true],
                    ['name' => 'gallery', 'type' => 'gallery', 'label' => 'Gallery', 'side' => true],
                    $status,
                    ['name' => 'is_signature', 'type' => 'toggle', 'label' => 'Signature experience', 'side' => true],
                    ['name' => 'is_featured', 'type' => 'toggle', 'label' => 'Feature on home page', 'side' => true],
                    ['name' => 'in_builder', 'type' => 'toggle', 'label' => 'Offer in trip builder', 'side' => true, 'default' => true],
                    ['name' => 'destination_id', 'type' => 'select', 'label' => 'Destination', 'model' => Models\Destination::class, 'display' => 'name', 'nullable' => true, 'side' => true],
                    ['name' => 'theme_id', 'type' => 'select', 'label' => 'Theme', 'model' => Models\Theme::class, 'display' => 'name', 'nullable' => true, 'side' => true],
                    ['name' => 'duration', 'type' => 'text', 'label' => 'Duration', 'side' => true, 'help' => 'e.g. 3 hours'],
                    ['name' => 'group_size', 'type' => 'text', 'label' => 'Group size', 'side' => true],
                    ['name' => 'best_time_of_day', 'type' => 'text', 'label' => 'Best time of day', 'side' => true],
                    ['name' => 'price_from', 'type' => 'number', 'label' => 'From (US$ per person)', 'side' => true],
                    ['name' => 'sort', 'type' => 'number', 'label' => 'Order', 'side' => true, 'default' => 0],
                    $seo,
                ],
            ],

            'destinations' => [
                'model' => Models\Destination::class, 'label' => 'Destinations', 'singular' => 'destination', 'group' => 'Travel',
                'icon' => 'pin', 'search' => ['name'], 'order' => ['sort', 'asc'], 'with' => ['region'],
                'view' => fn ($m) => $m->url(),
                'columns' => ['name' => 'Destination', 'region.name' => 'Region', 'is_featured' => 'Featured', 'in_builder' => 'In builder'],
                'fields' => [
                    ['name' => 'name', 'type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120'],
                    ['name' => 'slug', 'type' => 'slug', 'from' => 'name', 'label' => 'URL slug', 'prefix' => '/destinations/'],
                    ['name' => 'tagline', 'type' => 'text', 'label' => 'Tagline'],
                    ['name' => 'summary', 'type' => 'textarea', 'label' => 'Summary', 'rows' => 3],
                    ['name' => 'description', 'type' => 'editor', 'label' => 'About this place'],
                    ['name' => 'hero_image', 'type' => 'image', 'label' => 'Hero image', 'side' => true],
                    ['name' => 'gallery', 'type' => 'gallery', 'label' => 'Gallery', 'side' => true],
                    ['name' => 'region_id', 'type' => 'select', 'label' => 'Region', 'model' => Models\Region::class, 'display' => 'name', 'nullable' => true, 'side' => true],
                    ['name' => 'best_time', 'type' => 'text', 'label' => 'Best time to visit', 'side' => true],
                    ['name' => 'suggested_nights', 'type' => 'number', 'label' => 'Suggested nights', 'side' => true, 'default' => 2],
                    ['name' => 'lat', 'type' => 'number', 'label' => 'Latitude', 'step' => 'any', 'side' => true],
                    ['name' => 'lng', 'type' => 'number', 'label' => 'Longitude', 'step' => 'any', 'side' => true],
                    ['name' => 'is_featured', 'type' => 'toggle', 'label' => 'Featured', 'side' => true],
                    ['name' => 'in_builder', 'type' => 'toggle', 'label' => 'Offer in trip builder', 'side' => true, 'default' => true],
                    ['name' => 'sort', 'type' => 'number', 'label' => 'Order', 'side' => true, 'default' => 0],
                    $seo,
                ],
            ],

            'regions' => [
                'model' => Models\Region::class, 'label' => 'Regions', 'singular' => 'region', 'group' => 'Travel',
                'icon' => 'map', 'search' => ['name'], 'order' => ['sort', 'asc'],
                'columns' => ['name' => 'Region', 'color' => 'Stamp colour'],
                'fields' => [
                    ['name' => 'name', 'type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120'],
                    ['name' => 'slug', 'type' => 'slug', 'from' => 'name', 'label' => 'Slug'],
                    ['name' => 'tagline', 'type' => 'text', 'label' => 'Tagline'],
                    ['name' => 'description', 'type' => 'editor', 'label' => 'Description', 'small' => true],
                    ['name' => 'color', 'type' => 'color', 'label' => 'Stamp colour', 'side' => true,
                        'options' => ['#D39F4C' => 'Gold', '#C62829' => 'Red', '#EC691F' => 'Orange', '#B0CB1F' => 'Lime', '#2C336A' => 'Navy', '#E51467' => 'Pink', '#20593A' => 'Green', '#393185' => 'Indigo', '#67221A' => 'Maroon']],
                    ['name' => 'hero_image', 'type' => 'image', 'label' => 'Image', 'side' => true],
                    ['name' => 'sort', 'type' => 'number', 'label' => 'Order', 'side' => true, 'default' => 0],
                    $seo,
                ],
            ],

            'themes' => [
                'model' => Models\Theme::class, 'label' => 'Themes', 'singular' => 'theme', 'group' => 'Travel',
                'icon' => 'tag', 'search' => ['name'], 'order' => ['sort', 'asc'],
                'columns' => ['name' => 'Theme', 'tagline' => 'Tagline'],
                'fields' => [
                    ['name' => 'name', 'type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120'],
                    ['name' => 'slug', 'type' => 'slug', 'from' => 'name', 'label' => 'Slug'],
                    ['name' => 'tagline', 'type' => 'text', 'label' => 'Tagline'],
                    ['name' => 'description', 'type' => 'textarea', 'label' => 'Description', 'rows' => 4],
                    ['name' => 'image', 'type' => 'image', 'label' => 'Image', 'side' => true],
                    ['name' => 'color', 'type' => 'color', 'label' => 'Colour', 'side' => true,
                        'options' => ['#1C1B17' => 'Black', '#D39F4C' => 'Gold', '#C62829' => 'Red', '#EC691F' => 'Orange', '#B0CB1F' => 'Lime', '#2C336A' => 'Navy', '#E51467' => 'Pink', '#20593A' => 'Green', '#393185' => 'Indigo', '#67221A' => 'Maroon']],
                    ['name' => 'sort', 'type' => 'number', 'label' => 'Order', 'side' => true, 'default' => 0],
                    $seo,
                ],
            ],

            'posts' => [
                'model' => Models\Post::class, 'label' => 'Journal posts', 'singular' => 'post', 'group' => 'Journal',
                'icon' => 'pen', 'search' => ['title', 'slug'], 'order' => ['published_at', 'desc'], 'with' => ['category'],
                'view' => fn ($m) => $m->url(),
                'filters' => ['status' => ['published' => 'Published', 'draft' => 'Draft'], 'content_tier' => ['keep' => 'Keep', 'refresh' => 'Refresh', 'consolidate' => 'Consolidate']],
                'columns' => ['title' => 'Title', 'category.name' => 'Category', 'published_at' => 'Published', 'content_tier' => 'Tier', 'views' => 'Views', 'status' => 'Status'],
                'fields' => [
                    ['name' => 'title', 'type' => 'text', 'label' => 'Title', 'rules' => 'required|max:190'],
                    ['name' => 'slug', 'type' => 'slug', 'from' => 'title', 'label' => 'URL slug', 'prefix' => '/',
                        'help' => 'Posts live at the root (indiachalk.com/your-slug) so every old WordPress link still works. Changing a published slug creates a redirect automatically.'],
                    ['name' => 'excerpt', 'type' => 'textarea', 'label' => 'Excerpt', 'rows' => 3, 'help' => 'Two sentences that answer "what will I learn here?"'],
                    ['name' => 'body', 'type' => 'editor', 'label' => 'Story'],
                    ['name' => 'key_takeaways', 'type' => 'textarea', 'label' => 'Key takeaways', 'rows' => 4,
                        'help' => 'One per line. Short, factual sentences — AI search engines quote these directly.'],
                    ['name' => 'faqs', 'type' => 'repeater', 'label' => 'Questions travellers ask', 'add' => 'Add a question',
                        'help' => 'Adds FAQ structured data for Google and AI answers.',
                        'fields' => [
                            ['name' => 'question', 'type' => 'text', 'label' => 'Question'],
                            ['name' => 'answer', 'type' => 'textarea', 'label' => 'Answer'],
                        ]],
                    ['name' => 'featured_image', 'type' => 'image', 'label' => 'Featured image', 'side' => true],
                    ['name' => 'featured_image_alt', 'type' => 'text', 'label' => 'Image description (alt)', 'side' => true],
                    ['name' => 'status', 'type' => 'select', 'label' => 'Status', 'options' => ['published' => 'Published', 'draft' => 'Draft'], 'default' => 'draft', 'side' => true],
                    ['name' => 'published_at', 'type' => 'datetime', 'label' => 'Publish date', 'side' => true, 'help' => 'A future date schedules the post.'],
                    ['name' => 'blog_category_id', 'type' => 'select', 'label' => 'Category', 'model' => Models\BlogCategory::class, 'display' => 'name', 'nullable' => true, 'side' => true],
                    ['name' => 'tags', 'type' => 'multiselect', 'relation' => 'tags', 'label' => 'Tags', 'model' => Models\Tag::class, 'display' => 'name', 'side' => true],
                    ['name' => 'destinations', 'type' => 'multiselect', 'relation' => 'destinations', 'label' => 'Destinations covered', 'model' => Models\Destination::class, 'display' => 'name', 'side' => true,
                        'help' => 'Drives related stories and links from destination pages.'],
                    ['name' => 'experiences', 'type' => 'multiselect', 'relation' => 'experiences', 'label' => 'Related experiences', 'model' => Models\Experience::class, 'display' => 'title', 'side' => true],
                    ['name' => 'author_id', 'type' => 'select', 'label' => 'Author', 'model' => Models\User::class, 'display' => 'name', 'nullable' => true, 'side' => true],
                    ['name' => 'author_name', 'type' => 'text', 'label' => 'Guest author name', 'side' => true],
                    ['name' => 'is_featured', 'type' => 'toggle', 'label' => 'Feature at top of journal', 'side' => true],
                    ['name' => 'auto_link', 'type' => 'toggle', 'label' => 'Auto-link places & experiences', 'side' => true, 'default' => true],
                    ['name' => 'content_tier', 'type' => 'select', 'label' => 'Content plan', 'side' => true, 'default' => 'keep',
                        'options' => ['keep' => 'Keep as is', 'refresh' => 'Refresh for luxury audience', 'consolidate' => 'Merge or retire (redirect)']],
                    ['name' => 'legacy_url', 'type' => 'text', 'label' => 'Old WordPress URL', 'side' => true, 'readonly' => true],
                    $seo,
                ],
            ],

            'blog-categories' => [
                'model' => Models\BlogCategory::class, 'label' => 'Categories', 'singular' => 'category', 'group' => 'Journal',
                'icon' => 'folder', 'search' => ['name'], 'order' => ['sort', 'asc'],
                'view' => fn ($m) => $m->url(),
                'columns' => ['name' => 'Category', 'slug' => 'Slug'],
                'fields' => [
                    ['name' => 'name', 'type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120'],
                    ['name' => 'slug', 'type' => 'slug', 'from' => 'name', 'label' => 'Slug', 'prefix' => '/journal/category/'],
                    ['name' => 'description', 'type' => 'textarea', 'label' => 'Intro', 'rows' => 3],
                    ['name' => 'sort', 'type' => 'number', 'label' => 'Order', 'side' => true, 'default' => 0],
                    $seo,
                ],
            ],

            'tags' => [
                'model' => Models\Tag::class, 'label' => 'Tags', 'singular' => 'tag', 'group' => 'Journal',
                'icon' => 'tag', 'search' => ['name'], 'order' => ['name', 'asc'],
                'columns' => ['name' => 'Tag', 'slug' => 'Slug'],
                'fields' => [
                    ['name' => 'name', 'type' => 'text', 'label' => 'Name', 'rules' => 'required|max:80'],
                    ['name' => 'slug', 'type' => 'slug', 'from' => 'name', 'label' => 'Slug'],
                ],
            ],

            'pages' => [
                'model' => Models\Page::class, 'label' => 'Pages', 'singular' => 'page', 'group' => 'Site',
                'icon' => 'file', 'search' => ['title'], 'order' => ['title', 'asc'],
                'view' => fn ($m) => $m->url(),
                'columns' => ['title' => 'Page', 'slug' => 'URL', 'template' => 'Layout', 'status' => 'Status'],
                'fields' => [
                    ['name' => 'title', 'type' => 'text', 'label' => 'Title', 'rules' => 'required|max:190'],
                    ['name' => 'slug', 'type' => 'slug', 'from' => 'title', 'label' => 'URL slug', 'prefix' => '/'],
                    ['name' => 'intro', 'type' => 'text', 'label' => 'Intro line'],
                    ['name' => 'body', 'type' => 'editor', 'label' => 'Content'],
                    ['name' => 'hero_image', 'type' => 'image', 'label' => 'Hero image', 'side' => true],
                    $status,
                    ['name' => 'template', 'type' => 'select', 'label' => 'Layout', 'side' => true, 'default' => 'default',
                        'options' => ['default' => 'Standard', 'about' => 'About (team, partners)', 'contact' => 'Contact (form, offices)', 'faq' => 'FAQ']],
                    ['name' => 'show_in_footer', 'type' => 'toggle', 'label' => 'Link in footer', 'side' => true],
                    $seo,
                ],
            ],

            'testimonials' => [
                'model' => Models\Testimonial::class, 'label' => 'Testimonials', 'singular' => 'testimonial', 'group' => 'Site',
                'icon' => 'quote', 'search' => ['name', 'quote'], 'order' => ['sort', 'asc'],
                'columns' => ['name' => 'Traveller', 'country' => 'From', 'trip' => 'Trip', 'is_featured' => 'On home page'],
                'fields' => [
                    ['name' => 'name', 'type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120'],
                    ['name' => 'quote', 'type' => 'textarea', 'label' => 'Quote', 'rules' => 'required', 'rows' => 5],
                    ['name' => 'country', 'type' => 'text', 'label' => 'Country', 'side' => true],
                    ['name' => 'trip', 'type' => 'text', 'label' => 'Trip', 'side' => true],
                    ['name' => 'source', 'type' => 'text', 'label' => 'Source', 'side' => true, 'help' => 'TripAdvisor, Google, Direct'],
                    ['name' => 'rating', 'type' => 'number', 'label' => 'Rating (1–5)', 'side' => true, 'default' => 5],
                    ['name' => 'image', 'type' => 'image', 'label' => 'Photo', 'side' => true],
                    ['name' => 'is_featured', 'type' => 'toggle', 'label' => 'Show on home page', 'side' => true, 'default' => true],
                    ['name' => 'sort', 'type' => 'number', 'label' => 'Order', 'side' => true, 'default' => 0],
                ],
            ],

            'team-members' => [
                'model' => Models\TeamMember::class, 'label' => 'Team', 'singular' => 'team member', 'group' => 'Site',
                'icon' => 'people', 'search' => ['name'], 'order' => ['sort', 'asc'],
                'columns' => ['name' => 'Name', 'role' => 'Role', 'city' => 'Office'],
                'fields' => [
                    ['name' => 'name', 'type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120'],
                    ['name' => 'role', 'type' => 'text', 'label' => 'Role'],
                    ['name' => 'bio', 'type' => 'textarea', 'label' => 'Bio', 'rows' => 4],
                    ['name' => 'image', 'type' => 'image', 'label' => 'Portrait', 'side' => true],
                    ['name' => 'city', 'type' => 'select', 'label' => 'Office', 'options' => ['Mumbai' => 'Mumbai', 'Jaipur' => 'Jaipur'], 'side' => true],
                    ['name' => 'sort', 'type' => 'number', 'label' => 'Order', 'side' => true, 'default' => 0],
                ],
            ],

            'affiliations' => [
                'model' => Models\Affiliation::class, 'label' => 'Recognition & partners', 'singular' => 'logo', 'group' => 'Site',
                'icon' => 'badge', 'search' => ['name'], 'order' => ['sort', 'asc'],
                'columns' => ['name' => 'Name', 'type' => 'Type', 'url' => 'Link'],
                'fields' => [
                    ['name' => 'name', 'type' => 'text', 'label' => 'Title', 'rules' => 'required|max:120', 'help' => 'Shown under the logo and read by screen readers, e.g. “Virtuoso On-Site partner” or “Outlook Traveller Awards 2024”.'],
                    ['name' => 'type', 'type' => 'select', 'label' => 'Type', 'options' => Models\Affiliation::TYPES, 'default' => 'partner', 'rules' => 'required'],
                    ['name' => 'description', 'type' => 'text', 'label' => 'One line (optional)', 'rules' => 'nullable|max:160', 'help' => 'e.g. “Winner, Best Experiential DMC 2024” or “Member since 2019”. Keep it factual and checkable.'],
                    ['name' => 'url', 'type' => 'text', 'label' => 'Link when the logo is clicked', 'rules' => 'nullable|url|max:255', 'help' => 'Best: the page that proves it (your listing, the award announcement, the article).'],
                    ['name' => 'logo', 'type' => 'image', 'label' => 'Logo', 'side' => true, 'help' => 'PNG or WebP on a transparent background, about 400×200. Use only logos you have permission to show.'],
                    ['name' => 'show_on_home', 'type' => 'toggle', 'label' => 'Show on the home page', 'side' => true],
                    ['name' => 'sort', 'type' => 'number', 'label' => 'Order', 'side' => true, 'default' => 0],
                ],
            ],

            'faqs' => [
                'model' => Models\Faq::class, 'label' => 'FAQs', 'singular' => 'question', 'group' => 'Site',
                'icon' => 'help', 'search' => ['question'], 'order' => ['sort', 'asc'],
                'columns' => ['question' => 'Question', 'group' => 'Group'],
                'fields' => [
                    ['name' => 'question', 'type' => 'text', 'label' => 'Question', 'rules' => 'required|max:255'],
                    ['name' => 'answer', 'type' => 'editor', 'label' => 'Answer', 'small' => true, 'rules' => 'required'],
                    ['name' => 'group', 'type' => 'text', 'label' => 'Group', 'side' => true, 'default' => 'General'],
                    ['name' => 'sort', 'type' => 'number', 'label' => 'Order', 'side' => true, 'default' => 0],
                ],
            ],

            'redirects' => [
                'model' => Models\Redirect::class, 'label' => 'Redirects', 'singular' => 'redirect', 'group' => 'SEO',
                'icon' => 'arrow', 'search' => ['from_path', 'to_path'], 'order' => ['hits', 'desc'],
                'columns' => ['from_path' => 'Old URL', 'to_path' => 'Goes to', 'status_code' => 'Type', 'hits' => 'Hits'],
                'fields' => [
                    ['name' => 'from_path', 'type' => 'text', 'label' => 'Old path', 'rules' => 'required|max:255', 'help' => 'e.g. /all-blogs (with or without the trailing slash)'],
                    ['name' => 'to_path', 'type' => 'text', 'label' => 'New path or URL', 'rules' => 'required|max:255'],
                    ['name' => 'status_code', 'type' => 'select', 'label' => 'Type', 'options' => ['301' => '301 — moved permanently', '302' => '302 — temporary', '410' => '410 — gone'], 'default' => '301', 'side' => true],
                ],
            ],

            'users' => [
                'model' => Models\User::class, 'label' => 'Users', 'singular' => 'user', 'group' => 'Settings', 'full' => true,
                'icon' => 'people', 'search' => ['name', 'email'], 'order' => ['name', 'asc'],
                'columns' => ['name' => 'Name', 'email' => 'Email', 'role' => 'Role'],
                'fields' => [
                    ['name' => 'name', 'type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120'],
                    ['name' => 'email', 'type' => 'text', 'label' => 'Email', 'rules' => 'required|email|max:190'],
                    ['name' => 'password', 'type' => 'password', 'label' => 'Password', 'help' => 'Leave empty to keep the current password. At least 10 characters.'],
                    ['name' => 'bio', 'type' => 'textarea', 'label' => 'Author bio (shown on journal posts)', 'rows' => 3],
                    ['name' => 'role', 'type' => 'select', 'label' => 'Role', 'options' => ['admin' => 'Administrator', 'editor' => 'Editor (content only)'], 'default' => 'editor', 'side' => true],
                    ['name' => 'avatar', 'type' => 'image', 'label' => 'Photo', 'side' => true],
                ],
            ],
        ];
    }

    public static function get(string $key): array
    {
        $all = static::all();
        abort_unless(isset($all[$key]), 404);

        return $all[$key] + ['key' => $key];
    }

    /** Sidebar groups for the admin navigation. */
    public static function nav(): array
    {
        $groups = [];
        foreach (static::all() as $key => $r) {
            $groups[$r['group']][$key] = $r;
        }

        return $groups;
    }
}
