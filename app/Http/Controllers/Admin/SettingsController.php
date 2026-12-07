<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SettingsController extends Controller
{
    /** Grouped setting fields: key => [label, type, help]. */
    public static function schema(): array
    {
        return [
            'Brand & contact' => [
                'site_name' => ['Site name', 'text'],
                'legal_name' => ['Legal name', 'text'],
                'phone' => ['Phone', 'text'],
                'whatsapp' => ['WhatsApp number', 'text', 'Digits only with country code, e.g. 919819239871. Powers the floating WhatsApp button.'],
                'email' => ['Email', 'text'],
                'mumbai_address' => ['Mumbai office address', 'textarea'],
                'jaipur_address' => ['Jaipur office address', 'textarea'],
                'office_hours' => ['Office hours', 'text'],
            ],
            'Social' => [
                'instagram_url' => ['Instagram URL', 'text'],
                'facebook_url' => ['Facebook URL', 'text'],
                'linkedin_url' => ['LinkedIn URL', 'text'],
                'youtube_url' => ['YouTube URL', 'text'],
                'pinterest_url' => ['Pinterest URL', 'text'],
                'tripadvisor_url' => ['TripAdvisor URL', 'text'],
            ],
            'Home page' => [
                'home_hero_title' => ['Hero headline', 'text'],
                'home_hero_text' => ['Hero sentence', 'textarea'],
                'home_hero_image' => ['Hero image', 'image'],
                'home_hero_video' => ['Hero video (MP4 URL, optional)', 'text', 'Muted, looping. Keep it under 6 MB. The image shows while it loads and on slow connections.'],
                'home_manifesto' => ['Manifesto paragraph', 'textarea'],
            ],
            'Team (no names)' => [
                'team_title' => ['Heading', 'text'],
                'team_intro' => ['Opening paragraph', 'textarea'],
                'team_body' => ['Second paragraph', 'textarea'],
                'team_points' => ['Three short points', 'textarea', 'One per line as “Title: sentence”.'],
                'team_credentials' => ['Recognition and brands, as words', 'textarea', 'One name per line. Shown as plain text, not logos. Use the exact name of each award and brand, and only where the team member’s work is verifiable.'],
            ],
            'Payments' => [
                'bank_details' => ['Bank transfer details', 'textarea', 'Shown on payment pages under “Prefer a bank transfer?”. Account name, bank, account number, IFSC and SWIFT. Leave empty to hide. Gateway keys are set in the server .env file, not here.'],
                'pay_note' => ['Note on payment pages', 'textarea', 'One or two sentences, e.g. how cancellations and refunds work. Link to the full booking terms is added automatically.'],
            ],
            'Lead pop-up' => [
                'popup_enabled' => ['Show the pop-up', 'toggle'],
                'popup_delay' => ['Seconds on site before it appears', 'number', 'Best practice is 20–40 seconds of real browsing. It also appears when someone moves to leave, and never again for 14 days once closed.'],
                'popup_min_scroll' => ['Minimum scroll depth (%)', 'number', 'Only show to people who have scrolled at least this far.'],
                'popup_title' => ['Pop-up headline', 'text'],
                'popup_text' => ['Pop-up sentence', 'textarea'],
            ],
            'SEO & tracking' => [
                'seo_home_title' => ['Home page title', 'text'],
                'seo_default_description' => ['Default meta description', 'textarea'],
                'google_site_verification' => ['Google Search Console verification code', 'text'],
                'ga4_id' => ['Google Analytics 4 ID', 'text', 'e.g. G-XXXXXXX. Events are sent for every lead form.'],
                'gtm_id' => ['Google Tag Manager ID', 'text'],
                'meta_pixel_id' => ['Meta Pixel ID', 'text'],
                'block_search_engines' => ['Hide the whole site from search engines (staging only)', 'toggle'],
            ],
        ];
    }

    public function edit()
    {
        return view('admin.settings', ['schema' => static::schema()]);
    }

    public function update(Request $request)
    {
        foreach (static::schema() as $group => $fields) {
            foreach ($fields as $key => [$label, $type]) {
                $value = $type === 'toggle' ? ($request->boolean($key) ? '1' : '0') : $request->input($key);
                Setting::put($key, $value, $group);
            }
        }
        Cache::forget('llms.txt');

        return back()->with('status', 'Settings saved.');
    }
}
