<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $values = [
            'site_name' => 'India Chalk',
            'legal_name' => 'Kamaai India Chalk Pvt. Ltd.',
            'phone' => '+91 98192 39871',
            'whatsapp' => '919819239871',
            'email' => 'contact@indiachalk.com',
            'mumbai_address' => "Building No. 28, 3rd Floor, Raja Bahadur Mansion,\nBombay Samachar Marg, Fort, Mumbai 400023",
            'jaipur_address' => '',
            'office_hours' => 'Monday to Saturday, 10am–7pm IST',
            'instagram_url' => 'https://www.instagram.com/indiachalk/',
            'home_hero_title' => 'India, up close.',
            'home_hero_text' => 'Private, experience-led journeys across India, designed and run by our team on the ground. Meet the artisans, eat in family kitchens, walk with naturalists, and travel with someone looking after you all the way.',
            'home_hero_note' => 'Tailor-made for you. Reply within 24 hours.',
            'home_trust_points' => "Private car, driver and vetted local guides\nOne contact on WhatsApp, 24/7, throughout your trip\nTailor-made for you, reply within 24 hours\nGuides in English, Italian on request",
            'home_draft_promise' => 'Within 48 hours, a day-by-day plan with hotels and a clear price.',
            'home_hero_image' => '',
            'home_manifesto' => 'Across India, families draw rangoli at the doorstep with chalk and rice powder to welcome guests. India Chalk takes its name from that tradition: we chalk out each journey by hand, to welcome you properly.',
            'popup_enabled' => '1',
            'popup_delay' => '30',
            'popup_min_scroll' => '35',
            // The team, presented as a collective (no names). Verify every award and brand before launch.
            'team_title' => 'A boutique collective of India’s best travel minds',
            'team_intro' => 'India Chalk is a boutique platform. Instead of a large sales floor, we bring together specialists from across the travel industry (journey designers, destination experts, historians, hosts and operations leads) and put the right people on each journey.',
            'team_body' => 'Between them, our team has designed and delivered journeys for Virtuoso agencies and for brands such as Smithsonian Journeys, and their work has been recognised by Skift, the ICRT awards, Outlook Traveller and travel and tourism awards in India and abroad. The team scales with the trip: a family holiday gets one dedicated planner and a handful of trusted hosts; an incentive group gets a full operations crew on the ground.',
            'team_points' => "Experts, chosen for your trip: Each journey is shaped by the specialists who know that region, craft or kind of travel best.\nAward-recognised work: The team’s itineraries and experiences have been recognised by respected names in global travel.\nTrusted by the best in luxury travel: We plan to the standard expected by the world’s leading travel advisors and cultural travel brands.",
            'team_credentials' => "Skift\nICRT Awards\nOutlook Traveller\nTravel & tourism awards\nVirtuoso\nSmithsonian Journeys",
            'popup_title' => 'Let’s plan your India',
            'popup_text' => 'Tell us when you’d like to travel and what you love. We’ll reply within 24 hours with ideas and a draft plan. No obligation.',
            'seo_home_title' => 'India Chalk | Private Experiential Tours of India',
            'seo_default_description' => 'Tailor-made, private journeys across India for international travellers. Crafts, food, wildlife and the Himalaya, designed and run by our local team.',
            'block_search_engines' => '0',
        ];

        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
