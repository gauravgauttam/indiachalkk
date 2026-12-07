<?php

namespace Database\Seeders;

use App\Models\Affiliation;
use App\Models\Faq;
use App\Models\Page;
use App\Models\TeamMember;
use Illuminate\Database\Seeder;

/**
 * Core pages on their existing URLs. About copy is from "India Chalk — About Page Copy";
 * the travel-partners page draws on the Italian-market proposal (without its net rates).
 *
 * Left empty on purpose until real material exists:
 *  - Testimonials: add real reviews; the home section appears once there is one.
 *  - Affiliations: add only memberships you hold, with logos you may use.
 */
class SiteSeeder extends Seeder
{
    public function run(): void
    {
        $about = <<<'HTML'
<p>India is culture, art, food, heritage and festivals, and it changes every few hours on the road. No two travellers want to see it the same way. So we start with a simple question: what do <em>you</em> really want from this journey? Then we design it around you.</p>
<p>We didn’t set out to cover all of India at once. We began in one state and learned it properly: its people, its roads, its seasons. We only added new regions once we knew them just as well. That’s still how we grow.</p>
<h2>How we work</h2>
<ul>
<li><strong>Passion first.</strong> Every host we work with, from artisans to home cooks to naturalists, was someone whose passion we saw first. Only then did we invite them to host our guests.</li>
<li><strong>Only experts.</strong> Our guides and team are specialists in their regions and subjects. We’d rather work with fewer people who know more.</li>
<li><strong>Built around you.</strong> Every journey is personal. We design experiences, not standard tours, and shape each day around your interests and pace.</li>
<li><strong>Free to choose the best.</strong> We don’t own hotels or vehicles, so we’re never pushing our own. We go out of our way to find the right stay, guide or experience for you.</li>
<li><strong>Small by choice.</strong> We’re a small team and we take on a limited number of journeys, so each one gets our full attention.</li>
<li><strong>Reliable behind the scenes.</strong> Clear standard procedures for every booking, transfer and handover mean the details are handled consistently, every time.</li>
</ul>
<h2>Our approach</h2>
<p>In a world of instant AI-generated itineraries, we do something simpler: we ask the right questions. We take time to understand who you are, how you like to travel and what would make the trip unforgettable for you. Then we build it.</p>
HTML;

        $partners = <<<'HTML'
<p>India Chalk is a destination management company for tour operators and travel advisors who send guests to India. We design and run private and small-group journeys, with one team handling everything on the ground.</p>
<h2>What we handle</h2>
<ul>
<li>Itinerary design, from our signature journeys or built to your brief</li>
<li>Hand-picked hotels, heritage stays and palace hotels</li>
<li>Private air-conditioned vehicles with experienced drivers</li>
<li>Licensed local guides, with Italian-speaking guides on the Golden Triangle and Rajasthan circuits</li>
<li>Curated experiences with artisans, home cooks, priests and naturalists</li>
<li>24/7 ground support and emergency assistance for your guests</li>
</ul>
<h2>Working with us</h2>
<ul>
<li>Net rates for trade partners, with better rates for series departures and volume</li>
<li>Private and small-group departures</li>
<li>Itineraries and documents you can present under your own brand</li>
<li>Popular add-ons: Ranthambore tiger safaris, cooking classes and heritage walks, Ayurveda in Kerala, luxury desert camps in Jaisalmer</li>
</ul>
<p>Tell us about your clients and we’ll send our partner rates and a sample proposal.</p>
HTML;

        $pages = [
            ['About India Chalk', 'about-us', 'about', 'There’s more to India than meets the eye.', $about, true],
            ['Contact us', 'contact-us', 'contact', 'Write, call or WhatsApp us. We reply within 24 hours.', '<p>Tell us a little about your plans and we’ll come back within 24 hours with questions, ideas and a first plan.</p>', true],
            ['Frequently asked questions', 'faq', 'faq', 'Answers to the questions travellers ask us most.', '', true],
            ['For travel partners', 'travel-partners', 'contact', 'For tour operators and travel advisors sending guests to India.', $partners, true],
            ['Responsible travel', 'sustainability', 'default', 'How we travel lightly and work fairly with our hosts.', '<p>Our journeys are built around local hosts we know personally. We keep groups small, choose family-run and heritage stays where we can, and use jeeps rather than elephants at Amber Fort.</p><h2>Our commitments</h2><ul><li>Hosts are paid fairly and directly</li><li>No elephant rides or animal performances</li><li>Drivers are rested and vehicles maintained</li><li>Guides explain what is respectful to photograph</li></ul>', true],
            ['Privacy policy', 'privacy-policy', 'default', null, '<p><strong>Draft for review: have your lawyer approve this text before launch.</strong></p><p>This policy explains what personal information India Chalk (Kamaai India Chalk Pvt. Ltd.) collects through this website, why, and how it is protected.</p><h2>What we collect</h2><p>When you send an enquiry or use the trip builder we store the details you give us (name, email, phone, country, travel dates, the plan you built and your message) so we can reply and plan your trip. We also record which page you came from and campaign tags in the link, to understand which marketing works.</p><h2>Payments</h2><p>Payments are processed by Razorpay Software Pvt. Ltd. and PayPal. Your card, bank and PayPal details go directly to them and are never seen or stored by India Chalk. We keep a record of the amount, date, method and the transaction reference they return.</p><h2>Who we share it with</h2><p>Only the hotels, guides, drivers and hosts who deliver your journey, and only what they need (names, dates, dietary needs). We never sell your details.</p><h2>Analytics and cookies</h2><p>We use Google Analytics to see how the site is used. You can block these cookies in your browser without affecting your enquiry or payment.</p><h2>Your rights</h2><p>Ask us at any time to see, correct or delete your details by writing to contact@indiachalk.com.</p>', true],
            ['Booking terms', 'terms-and-conditions', 'default', null, '<p><strong>Draft for review: replace the bracketed figures with your own policy and have it approved before launch.</strong></p><h2>Quotes and confirmation</h2><p>Every journey is quoted for you in writing. Your booking is confirmed when we receive the deposit shown on your payment link and send written confirmation.</p><h2>Payments</h2><ul><li>Deposit: [30]% of the journey price to confirm.</li><li>Balance: due [45] days before arrival. Bookings made closer to arrival are paid in full.</li><li>You can pay by card, UPI or netbanking through Razorpay, by PayPal, or by bank transfer. Bank charges for international transfers are paid by the sender.</li><li>Prices are in the currency shown on your quote. Your card issuer may apply its own exchange rate or fees.</li></ul><h2>Cancellations by you</h2><ul><li>More than [60] days before arrival: deposit refunded less [non-refundable supplier costs].</li><li>[60–31] days: [50]% of the journey price is retained.</li><li>30 days or less: [100]% is retained.</li></ul><p>Refunds go back to the original payment method within [14] working days.</p><h2>Changes</h2><p>We will always try to accommodate changes. Where hotels or suppliers charge for a change, we pass that cost on at actual.</p><h2>Insurance</h2><p>We strongly recommend travel insurance covering cancellation, medical care and evacuation.</p><h2>Contact</h2><p>Questions about these terms: contact@indiachalk.com.</p>', true],
        ];
        $seoTitles = [
            'about-us' => 'About India Chalk: experiential travel designers in India',
            'contact-us' => 'Contact India Chalk: plan a private trip to India',
            'faq' => 'India travel FAQs: planning, visas, safety and pricing',
            'travel-partners' => 'India DMC for tour operators and travel advisors',
        ];
        foreach ($pages as [$title, $slug, $tpl, $intro, $body, $footer]) {
            Page::updateOrCreate(['slug' => $slug], ['title' => $title, 'template' => $tpl, 'intro' => $intro, 'body' => $body, 'show_in_footer' => $footer, 'status' => 'published', 'seo_title' => $seoTitles[$slug] ?? null]);
        }

        // The team is presented as a collective without names (Admin → Site settings → Team).
        // Named profiles can still be added in Admin → Team; none are seeded.

        // Memberships are added in the admin only when held and verifiable.
        Affiliation::query()->delete();

        $faqs = [
            ['Planning', 'How does a tailor-made journey work?', '<p>Tell us your idea: dates, interests and travel style. Within 48 hours we send a day-by-day plan with hotels and a clear price, then refine it with you by email, call or WhatsApp until it feels right.</p>'],
            ['Planning', 'Can I change one of your signature journeys?', '<p>Always. Every day, hotel and experience can be changed. Use “Customise this journey” to reshape it yourself, or tell us what you’d like.</p>'],
            ['Planning', 'Do you offer Italian-speaking guides?', '<p>Yes. Our guides speak English, and Italian-speaking guides are available on request, especially on the Golden Triangle and Rajasthan circuits.</p>'],
            ['Before you go', 'Do I need a visa for India?', '<p>Most nationalities can apply for an Indian e-Visa online. We’ll send you the official link and a simple checklist.</p>'],
            ['Before you go', 'What is the best time to visit?', '<p>October to March suits most of India, including Rajasthan, the Golden Triangle, Varanasi and Kerala. Ladakh is best from June to September.</p>'],
            ['On the ground', 'Is India safe for travellers?', '<p>We use private vehicles with experienced drivers, licensed guides and stays we’ve visited ourselves. Solo women travellers are welcome, and we plan with that in mind.</p>'],
            ['On the ground', 'What about health and comfort?', '<p>We choose trusted restaurants, keep bottled water in your car, pace the days sensibly, and help you find a doctor if you ever need one.</p>'],
            ['On the ground', 'Will someone be available during my trip?', '<p>Yes. One India Chalk contact knows your trip and is on WhatsApp 24/7, from airport pickup to departure.</p>'],
            ['Prices and bookings', 'What does the price include?', '<p>One all-inclusive quote with no hidden extras: hotels with breakfast, private car and driver, guides, the monuments and experiences in your itinerary, transfers and taxes. International flights, visas, insurance and most meals are extra.</p>'],
            ['Prices and bookings', 'What if my plans change?', '<p>Our booking terms are clear and fair, and we’ll always help you rearrange.</p>'],
            ['For travel partners', 'Do you work with tour operators and travel advisors?', '<p>Yes. We act as ground partner for agencies and advisors, with net rates, private and small-group departures and 24/7 support. See <a href="/travel-partners">For travel partners</a>.</p>'],
        ];
        Faq::query()->delete();
        foreach ($faqs as $i => [$group, $q, $a]) {
            Faq::create(['question' => $q, 'group' => $group, 'answer' => $a, 'sort' => $i]);
        }
    }
}
