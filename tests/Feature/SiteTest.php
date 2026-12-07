<?php

namespace Tests\Feature;

use App\Models\Experience;
use App\Models\Itinerary;
use App\Models\Lead;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Smoke tests for every public page, the lead endpoint, legacy redirects and the admin. Run: php artisan test */
class SiteTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_public_pages_render(): void
    {
        $journey = Itinerary::first();
        $experience = Experience::first();
        $post = Post::first();

        foreach (['/', '/journeys', '/journeys/'.$journey->slug, '/experiences', '/experiences/'.$experience->slug,
            '/destinations', '/destinations/jaipur', '/experiences/theme/crafts-and-artisans', '/journeys?length[]=short', '/experiences?region[]=rajasthan', '/travel-partners', '/plan-your-trip', '/plan-your-trip?from='.$journey->slug,
            '/journal', '/journal/category/crafts-makers', '/'.$post->slug, '/about-us', '/contact-us', '/faq',
            '/sitemap.xml', '/robots.txt', '/llms.txt', '/feed'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_legacy_wordpress_urls_redirect(): void
    {
        $this->get('/all-blogs')->assertRedirect('/journal');
        $this->get('/itinerary/the-royal-heart-of-india')->assertRedirect('/journeys/the-royal-heart-of-india');
        $this->get('/experience/block-printing-sanganeri-experience-with-raj-kumar-pandey')->assertStatus(301);
    }

    public function test_unknown_url_is_404_and_logged(): void
    {
        $this->get('/this-page-never-existed')->assertNotFound();
        $this->assertDatabaseHas('not_found_logs', ['path' => '/this-page-never-existed']);
    }

    public function test_builder_lead_is_stored(): void
    {
        $journey = Itinerary::first();
        $this->postJson('/enquire', [
            'type' => 'builder',
            'name' => 'Asha Test',
            'email' => 'asha@example.com',
            'trip_plan' => json_encode($journey->builderPlan()),
        ])->assertOk()->assertJson(['ok' => true]);

        $lead = Lead::first();
        $this->assertSame('builder', $lead->type);
        $this->assertNotEmpty($lead->trip_plan);
        $this->assertSame($journey->nights, $lead->nights);
    }

    public function test_quote_request_records_context_and_source(): void
    {
        $journey = Itinerary::first();
        $this->postJson('/enquire', [
            'type' => 'quote', 'name' => 'Marco Test', 'email' => 'marco@example.com',
            'itinerary_id' => $journey->id, 'context' => 'Journey: '.$journey->title, 'heard_about' => 'Instagram',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('leads', ['type' => 'quote', 'heard_about' => 'Instagram', 'itinerary_id' => $journey->id]);
    }

    public function test_lead_requires_email(): void
    {
        $this->postJson('/enquire', ['type' => 'popup', 'name' => 'No Email'])->assertStatus(422);
    }

    public function test_admin_requires_login_and_renders(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');

        $admin = User::where('role', 'admin')->first();
        foreach (['/admin', '/admin/leads', '/admin/posts', '/admin/posts/create', '/admin/itineraries/'.Itinerary::first()->id.'/edit',
            '/admin/experiences', '/admin/settings', '/admin/tools', '/admin/redirects'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_security_basics(): void
    {
        // No open redirect through the trailing-slash rule.
        $loc = $this->get('//evil.example/')->headers->get('Location');
        $this->assertTrue($loc === null || str_starts_with($loc, url('/')), 'Redirected off-site: '.$loc);

        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        $clean = \App\Support\HtmlSanitizer::clean('<p onclick="x()">Hi<script>alert(1)</script></p><a href="javascript:alert(1)">x</a><iframe src="https://evil.example"></iframe>');
        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('iframe', $clean);

        $this->get('/robots.txt')->assertSee('Disallow: /pay/');
    }

    public function test_editor_html_is_sanitised_on_save(): void
    {
        $admin = \App\Models\User::where('role', 'admin')->first();
        $page = \App\Models\Page::where('slug', 'sustainability')->first();
        $this->actingAs($admin)->put('/admin/pages/'.$page->id, ['title' => $page->title, 'slug' => $page->slug, 'template' => 'default', 'status' => 'published', 'body' => '<p>Safe</p><img src=x onerror=alert(1)>']);
        $this->assertStringNotContainsString('onerror', (string) $page->fresh()->body);
    }
}
