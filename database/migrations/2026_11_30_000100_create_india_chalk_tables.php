<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Shared SEO columns for every public content type. */
    private function seo(Blueprint $t): void
    {
        $t->string('seo_title')->nullable();
        $t->string('meta_description', 320)->nullable();
        $t->string('og_image')->nullable();
        $t->string('canonical_url')->nullable();
        $t->boolean('noindex')->default(false);
    }

    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->longText('value')->nullable();
            $t->string('group')->default('general');
            $t->timestamps();
        });

        Schema::create('regions', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('tagline')->nullable();
            // One of the brand secondary colours; tints the stamp for this region.
            $t->string('color', 9)->default('#D39F4C');
            $t->longText('description')->nullable();
            $t->string('hero_image')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $this->seo($t);
            $t->timestamps();
        });

        Schema::create('destinations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('tagline')->nullable();
            $t->text('summary')->nullable();
            $t->longText('description')->nullable();
            $t->string('hero_image')->nullable();
            $t->json('gallery')->nullable();
            $t->string('best_time')->nullable();
            $t->unsignedTinyInteger('suggested_nights')->default(2);
            $t->decimal('lat', 9, 6)->nullable();
            $t->decimal('lng', 9, 6)->nullable();
            $t->boolean('is_featured')->default(false);
            $t->boolean('in_builder')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $this->seo($t);
            $t->timestamps();
        });

        Schema::create('themes', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('tagline')->nullable();
            $t->text('description')->nullable();
            $t->string('image')->nullable();
            $t->string('color', 9)->default('#1C1B17');
            $t->unsignedInteger('sort')->default(0);
            $this->seo($t);
            $t->timestamps();
        });

        Schema::create('experiences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('destination_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('theme_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('tagline')->nullable();
            $t->text('summary')->nullable();
            $t->longText('description')->nullable();
            $t->string('host_name')->nullable();
            $t->string('host_role')->nullable();
            $t->text('host_bio')->nullable();
            $t->string('host_image')->nullable();
            $t->string('duration')->nullable();
            $t->string('group_size')->nullable();
            $t->string('best_time_of_day')->nullable();
            $t->json('highlights')->nullable();
            $t->text('inclusions')->nullable();
            $t->string('hero_image')->nullable();
            $t->json('gallery')->nullable();
            $t->unsignedInteger('price_from')->nullable(); // per person, USD; null = on request
            $t->boolean('is_signature')->default(false);
            $t->boolean('is_featured')->default(false);
            $t->boolean('in_builder')->default(true);
            $t->string('status')->default('published');
            $t->unsignedInteger('sort')->default(0);
            $this->seo($t);
            $t->timestamps();
        });

        Schema::create('itineraries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('theme_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('tagline')->nullable();
            $t->text('summary')->nullable();
            $t->longText('overview')->nullable();
            $t->unsignedTinyInteger('nights')->default(7);
            $t->string('route')->nullable(); // "Delhi – Agra – Jaipur"
            $t->string('best_season')->nullable();
            $t->string('ideal_for')->nullable();
            $t->string('pace')->nullable();
            $t->json('highlights')->nullable();
            $t->text('inclusions')->nullable();
            $t->text('exclusions')->nullable();
            // Day-by-day plan: [{title, destination_id, nights, experience_ids[], body, stay, meals}]
            $t->json('days')->nullable();
            $t->string('hero_image')->nullable();
            $t->json('gallery')->nullable();
            $t->unsignedInteger('price_from')->nullable();
            $t->boolean('is_classic')->default(false);
            $t->boolean('is_featured')->default(false);
            $t->string('status')->default('published');
            $t->unsignedInteger('sort')->default(0);
            $this->seo($t);
            $t->timestamps();
        });

        Schema::create('blog_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $this->seo($t);
            $t->timestamps();
        });

        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('blog_category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('author_name')->nullable();
            $t->string('title');
            $t->string('slug')->unique(); // served at /{slug} to keep legacy WordPress URLs
            $t->text('excerpt')->nullable();
            $t->longText('body')->nullable();
            $t->string('featured_image')->nullable();
            $t->string('featured_image_alt')->nullable();
            // GEO: short, quotable answers that AI search engines lift directly
            $t->text('key_takeaways')->nullable();
            $t->json('faqs')->nullable();
            $t->string('status')->default('draft'); // draft | published | scheduled
            $t->timestamp('published_at')->nullable();
            $t->timestamp('content_updated_at')->nullable();
            $t->unsignedSmallInteger('reading_minutes')->default(4);
            $t->boolean('is_featured')->default(false);
            $t->boolean('auto_link')->default(true);
            // Migration bookkeeping
            $t->unsignedBigInteger('wp_id')->nullable()->unique();
            $t->string('legacy_url')->nullable();
            $t->string('content_tier')->default('keep'); // keep | refresh | consolidate
            $t->unsignedBigInteger('views')->default(0);
            $this->seo($t);
            $t->timestamps();
            $t->index(['status', 'published_at']);
        });

        Schema::create('tags', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->timestamps();
        });

        Schema::create('post_tag', function (Blueprint $t) {
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $t->primary(['post_id', 'tag_id']);
        });

        Schema::create('destination_post', function (Blueprint $t) {
            $t->foreignId('destination_id')->constrained()->cascadeOnDelete();
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->primary(['destination_id', 'post_id']);
        });

        Schema::create('experience_post', function (Blueprint $t) {
            $t->foreignId('experience_id')->constrained()->cascadeOnDelete();
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->primary(['experience_id', 'post_id']);
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('intro')->nullable();
            $t->longText('body')->nullable();
            $t->string('hero_image')->nullable();
            $t->string('template')->default('default'); // default | about | contact | faq
            $t->string('status')->default('published');
            $t->boolean('show_in_footer')->default(false);
            $this->seo($t);
            $t->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('country')->nullable();
            $t->text('quote');
            $t->string('trip')->nullable();
            $t->unsignedTinyInteger('rating')->default(5);
            $t->string('source')->nullable(); // TripAdvisor, Google, Direct
            $t->string('image')->nullable();
            $t->boolean('is_featured')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('team_members', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('role')->nullable();
            $t->string('city')->nullable();
            $t->text('bio')->nullable();
            $t->string('image')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('affiliations', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('logo')->nullable();
            $t->string('url')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('faqs', function (Blueprint $t) {
            $t->id();
            $t->string('group')->default('General');
            $t->string('question');
            $t->text('answer');
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->string('reference')->unique(); // IC-2611-4F2K
            $t->string('type')->default('enquiry'); // popup | enquiry | contact | builder | newsletter
            $t->string('name')->nullable();
            $t->string('email');
            $t->string('phone')->nullable();
            $t->string('country')->nullable();
            $t->string('travel_month')->nullable();
            $t->unsignedSmallInteger('nights')->nullable();
            $t->unsignedSmallInteger('adults')->nullable();
            $t->unsignedSmallInteger('children')->nullable();
            $t->string('budget')->nullable();
            $t->json('interests')->nullable();
            $t->text('message')->nullable();
            $t->foreignId('itinerary_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('experience_id')->nullable()->constrained()->nullOnDelete();
            // The custom plan from the trip builder: [{destination_id, nights, experience_ids[]}]
            $t->json('trip_plan')->nullable();
            $t->string('source_url')->nullable();
            $t->json('utm')->nullable();
            $t->string('status')->default('new'); // new | contacted | proposal | won | lost
            $t->text('notes')->nullable();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->boolean('consent')->default(false);
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index(['status', 'created_at']);
        });

        Schema::create('redirects', function (Blueprint $t) {
            $t->id();
            $t->string('from_path')->unique();   // "/all-blogs" (no trailing slash)
            $t->string('to_path');
            $t->unsignedSmallInteger('status_code')->default(301);
            $t->unsignedBigInteger('hits')->default(0);
            $t->timestamp('last_hit_at')->nullable();
            $t->timestamps();
        });

        // 404s seen on the new site, so missed legacy URLs can be turned into redirects.
        Schema::create('not_found_logs', function (Blueprint $t) {
            $t->id();
            $t->string('path')->unique();
            $t->string('referrer')->nullable();
            $t->unsignedBigInteger('hits')->default(1);
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamps();
        });

        Schema::create('media', function (Blueprint $t) {
            $t->id();
            $t->string('path');
            $t->string('original_name')->nullable();
            $t->string('mime')->nullable();
            $t->unsignedBigInteger('size')->default(0);
            $t->string('alt')->nullable();
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['media', 'not_found_logs', 'redirects', 'leads', 'faqs', 'affiliations', 'team_members',
            'testimonials', 'pages', 'experience_post', 'destination_post', 'post_tag', 'tags', 'posts',
            'blog_categories', 'itineraries', 'experiences', 'themes', 'destinations', 'regions', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
