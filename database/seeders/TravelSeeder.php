<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\Experience;
use App\Models\Itinerary;
use App\Models\Region;
use App\Models\Theme;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Catalogue from "India Chalk — Itinerary Pages" and "India Chalk — Home Page Copy" (Nov 2026).
 *
 * No photos are seeded on purpose: the old site's photo library includes files of unclear
 * ownership, so every image slot shows the branded placeholder until your own trip photos
 * are uploaded in the admin (WebP, under ~200 KB, descriptive alt text).
 * Prices are left as "Price on request" until public guide prices are set.
 */
class TravelSeeder extends Seeder
{
    public function run(): void
    {
        $regions = [
            ['Rajasthan', 'Forts, painted towns, desert and the craft quarters of the old kingdoms', '#D39F4C'],
            ['North India', 'Mughal cities, the Ganges and the Golden Triangle', '#C62829'],
            ['Central India', 'Forgotten palaces and sculpted temples in the heartland', '#67221A'],
            ['South India', 'Palace cities, ruined capitals, tea hills and backwaters', '#20593A'],
            ['West India', 'Portuguese Goa and the city of Mumbai', '#EC691F'],
            ['The Himalaya', 'Mountain villages, monasteries and gentle treks', '#2C336A'],
        ];
        foreach ($regions as $i => [$name, $tagline, $color]) {
            Region::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'tagline' => $tagline, 'color' => $color, 'sort' => $i]);
        }
        $region = fn (string $slug) => Region::where('slug', $slug)->value('id');

        // name, region, tagline, summary, best time, suggested nights, lat, lng, featured
        $destinations = [
            ['Delhi', 'north-india', 'Old lanes, Mughal tombs and India Gate', 'Where most journeys begin: the Jama Masjid and the bazaars of Chandni Chowk, Humayun’s garden tomb and the Qutub Minar.', 'October to March', 2, 28.6139, 77.2090, true],
            ['Agra', 'north-india', 'The Taj Mahal, at its quietest hour', 'The Taj Mahal at sunrise, Agra Fort, the “Baby Taj” and workshops where pietra dura inlay is still practised.', 'October to March', 1, 27.1767, 78.0081, true],
            ['Jaipur', 'rajasthan', 'The Pink City and its craftspeople', 'Amber Fort, the City Palace, the Jantar Mantar observatory and the Hawa Mahal, with block printers and gem cutters a short drive away.', 'October to March', 2, 26.9124, 75.7873, true],
            ['Mandawa', 'rajasthan', 'Shekhawati’s painted havelis', 'A merchant town of havelis painted with gods, trains and maharajas by the families who built them.', 'October to March', 1, 28.0552, 75.1497, false],
            ['Bikaner', 'rajasthan', 'Junagarh Fort and the sweet shops', 'One of Rajasthan’s finest palace interiors at Junagarh Fort, and an old city of bazaars and sweet shops.', 'October to March', 1, 28.0229, 73.3119, false],
            ['Jaisalmer', 'rajasthan', 'A living fort in the Thar Desert', 'A golden fort still home to families after 850 years, carved havelis, and camel rides into the Sam dunes at sunset.', 'November to February', 2, 26.9157, 70.9083, true],
            ['Jodhpur', 'rajasthan', 'The Blue City below Mehrangarh', 'Mehrangarh Fort, the blue lanes of the old city and the Bishnoi villages, known for protecting wildlife for over 500 years.', 'October to March', 2, 26.2389, 73.0243, true],
            ['Udaipur', 'rajasthan', 'The city of lakes', 'The City Palace, miniature-painting workshops and a sunset boat on Lake Pichola. On the way, the marble Jain temples of Ranakpur.', 'September to March', 2, 24.5854, 73.7125, true],
            ['Pushkar', 'rajasthan', 'A sacred lake and its ghats', 'Evenings on the ghats as prayers begin, and one of very few Brahma temples in India.', 'October to March', 1, 26.4897, 74.5511, false],
            ['Ranthambore', 'rajasthan', 'Tiger country', 'A national park of dry forest and ruined forts, and one of the best places in India to see tigers.', 'October to April', 2, 26.0173, 76.5026, false],
            ['Orchha', 'central-india', 'Palaces and cenotaphs on the Betwa river', 'A forgotten Bundela capital: the Jahangir Mahal, the Raja Mahal and royal cenotaphs along the river.', 'October to March', 1, 25.3519, 78.6420, false],
            ['Khajuraho', 'central-india', 'Sculpted temples', 'The Western Group of temples, a UNESCO World Heritage Site famous for its sculpture.', 'October to March', 1, 24.8318, 79.9199, false],
            ['Varanasi', 'north-india', 'One of the oldest living cities on earth', 'The evening aarti on the ghats, a boat on the Ganges at dawn, the old city’s lanes and Sarnath nearby.', 'October to March', 2, 25.3176, 82.9739, true],
            ['Bengaluru', 'south-india', 'Gateway to the south', 'Arrival city for journeys through Karnataka to Mysore and Hampi.', 'October to March', 1, 12.9716, 77.5946, false],
            ['Mysore', 'south-india', 'A palace city', 'Mysore Palace, Chamundi Hill, the Devaraja flower and spice market, and Tipu Sultan’s island fortress at Srirangapatna.', 'October to March', 1, 12.2958, 76.6394, false],
            ['Hampi', 'south-india', 'Capital of the Vijayanagara Empire', 'Temples and royal ruins across a landscape of giant boulders and banana groves. A UNESCO World Heritage Site that deserves time.', 'October to February', 3, 15.3350, 76.4600, true],
            ['Goa', 'west-india', 'Portuguese churches and quiet beaches', 'The Basilica of Bom Jesus, the churches of Old Goa and the painted Latin quarter of Fontainhas in Panjim.', 'November to March', 2, 15.4909, 73.8278, false],
            ['Kochi', 'south-india', 'Fishing nets, spice warehouses and Kathakali', 'Fort Kochi’s Chinese fishing nets and old Dutch and Portuguese houses, Mattancherry Palace and the Jewish quarter.', 'October to March', 2, 9.9312, 76.2673, true],
            ['Munnar', 'south-india', 'Tea estates and misty hills', 'Tea gardens, a tea factory and Eravikulam National Park, home of the rare Nilgiri tahr.', 'September to May', 2, 10.0889, 77.0595, false],
            ['Thekkady', 'south-india', 'Spice forests and Periyar Lake', 'Spice-plantation walks and a boat on Periyar Lake to look for elephants and birds.', 'October to March', 1, 9.6031, 77.1615, false],
            ['Alleppey', 'south-india', 'Kerala’s backwaters by houseboat', 'A private houseboat through canals, villages, paddy fields and churches, with meals cooked on board.', 'November to February', 1, 9.4981, 76.3388, false],
            ['Marari', 'south-india', 'A quiet fishing-village beach', 'Two slow days by the sea: swim, cycle through the village, or book an Ayurvedic massage.', 'November to March', 2, 9.6000, 76.3000, false],
            ['Mumbai', 'west-india', 'Our home port', 'Art deco, Irani cafés and galleries: the city where India Chalk is based.', 'November to March', 2, 19.0760, 72.8777, false],
            ['Leh', 'the-himalaya', 'Monasteries above the Indus', 'High-desert Ladakh: monasteries, apricot villages and gentle walks with mountain views.', 'June to September', 3, 34.1526, 77.5771, false],
        ];
        foreach ($destinations as $i => [$name, $reg, $tag, $summary, $best, $nights, $lat, $lng, $featured]) {
            Destination::updateOrCreate(['slug' => Str::slug($name)], [
                'name' => $name, 'region_id' => $region($reg), 'tagline' => $tag, 'summary' => $summary,
                'description' => '<p>'.e($summary).'</p>', 'hero_image' => null, 'best_time' => $best,
                'suggested_nights' => $nights, 'lat' => $lat, 'lng' => $lng, 'is_featured' => $featured, 'sort' => $i,
            ]);
        }
        $dest = fn (string $slug) => Destination::where('slug', $slug)->value('id');

        // The six tiles from the home page copy, "Travel India your way".
        $themes = [
            ['Crafts and artisans', 'Sit with weavers, potters and printers, and bring home something you made', '#D39F4C'],
            ['Food and kitchens', 'Spice markets, street food walks and cooking in family homes', '#EC691F'],
            ['Wildlife and nature', 'Tiger reserves, birding wetlands and forest lodges with expert naturalists', '#20593A'],
            ['The Himalaya', 'Mountain villages, monasteries and gentle treks with mountain views', '#2C336A'],
            ['Spiritual India', 'Riverside ghats, temple rituals and quiet ashrams, respectfully explained', '#E51467'],
            ['Village and rural life', 'Homestays, farm visits and festivals far from the tourist trail', '#67221A'],
        ];
        foreach ($themes as $i => [$name, $tag, $color]) {
            Theme::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'tagline' => $tag, 'description' => $tag, 'color' => $color, 'sort' => $i]);
        }
        $theme = fn (?string $slug) => $slug ? Theme::where('slug', $slug)->value('id') : null;

        // title, destination, theme, tagline, summary, host name, host role, duration, signature, highlights
        $experiences = [
            ['Sanganeri block printing with Raj Kumar Pandey', 'jaipur', 'crafts-and-artisans', 'Carve, dye and print beside a master printer',
                'A morning in a family workshop in Sanganer, where hand-block printing has been practised for centuries. Raj Kumar Pandey shows you carving, natural dyes and how each colour is lined up by eye, then hands you the block.',
                'Raj Kumar Pandey', 'Master block printer, Sanganer', '2 hours 30 minutes', true,
                ['Watch teak blocks carved by hand', 'Mix natural dyes', 'Print your own length of cotton to take home']],
            ['Pichwai painting in a Nathdwara studio', 'udaipur', 'crafts-and-artisans', 'Grind pigments with a painter of Krishna’s festivals',
                'Pichwai are devotional cloth paintings made for the Shrinathji temple. In a working studio you see how mineral pigments and gold leaf are prepared, and paint a small panel under the painter’s eye.',
                null, 'Pichwai painter', '3 hours', false, ['Grind mineral pigments on stone', 'Learn what each motif means', 'Paint a lotus panel to take home']],
            ['Jutti making with a Jaipur leathersmith', 'jaipur', 'crafts-and-artisans', 'From hide to hand-stitched slipper',
                'In a lane of the old city, a leathersmith family shows how the embroidered Rajasthani jutti is cut, stitched and finished, and can measure you for a pair.',
                null, 'Leathersmith family, Jaipur old city', '2 hours', false, ['See juttis cut and stitched by hand', 'Choose leather and embroidery', 'Order a pair made to measure']],
            ['String puppets with a kathputli family', 'jaipur', 'crafts-and-artisans', 'Carve, dress and work a Rajasthani puppet',
                'Meet a family of kathputli puppeteers at home, learn how a puppet is carved and strung, and take part in a short performance.',
                null, 'Kathputli puppeteer family', '2 hours', false, ['Paint a puppet head', 'Learn to work the strings', 'A short family performance']],
            ['Bandhej tie-and-dye in Jodhpur', 'jodhpur', 'crafts-and-artisans', 'Thousands of tiny knots, one bright cloth',
                'Bandhej is tied knot by knot, often by women working from home. Join a workshop in the old city to tie, dye and open your own piece.',
                null, 'Bandhej workshop, Jodhpur old city', '2 hours 30 minutes', false, ['Tie a traditional pattern', 'Dye in two colours', 'Unfold the finished cloth']],
            ['Pietra dura with Agra’s marble-inlay craftsmen', 'agra', 'crafts-and-artisans', 'The Taj Mahal’s craft, still practised',
                'Visit a marble-inlay workshop where semi-precious stones are cut and set into marble the way they were for the Taj Mahal.',
                null, 'Marble-inlay workshop, Agra', '1 hour 30 minutes', false, ['See stones cut and shaped by hand', 'Watch inlay set into marble', 'Try a simple piece yourself']],
            ['Silk weavers of Varanasi', 'varanasi', 'crafts-and-artisans', 'Banarasi silk on a family loom',
                'A morning with a silk-weaving family in Varanasi, whose looms produce the brocades the city is known for.',
                null, 'Silk-weaving family, Varanasi', '1 hour 30 minutes', false, ['See a Banarasi loom at work', 'Learn how brocade patterns are set', 'Buy directly from the weavers']],
            ['Old Delhi by cycle-rickshaw and street food', 'delhi', 'food-and-kitchens', 'The Jama Masjid, Chandni Chowk and the kitchens behind them',
                'A cycle-rickshaw through Chandni Chowk and street-food tastings with your guide in the lanes around the Jama Masjid.',
                null, 'Old Delhi food guide', '3 hours', true, ['Cycle-rickshaw through Chandni Chowk', 'Street-food tastings in family-run shops', 'The Jama Masjid']],
            ['Cooking with a Jaipur family', 'jaipur', 'food-and-kitchens', 'Dal baati and a family table',
                'Cook a Rajasthani meal with a Jaipur family in their home kitchen, then sit down to eat it together.',
                null, 'Home cook, Jaipur', '3 hours', false, ['Shop for spices with your host', 'Cook dal baati and seasonal dishes', 'Eat together at the family table']],
            ['Bikaner’s sweet-makers', 'bikaner', 'food-and-kitchens', 'Bhujia, rasgulla and family halwais',
                'Bikaner is Rajasthan’s snack capital. Visit family sweet-makers at work in the old city bazaars.',
                null, 'Halwai family, Bikaner', '2 hours', false, ['Watch bhujia made by hand', 'Tastings at family shops', 'A walk through the old city bazaars']],
            ['Spice-plantation walk in Thekkady', 'thekkady', 'food-and-kitchens', 'Cardamom, pepper and cinnamon on the plant',
                'A guided walk through a spice plantation in the Western Ghats, seeing how cardamom, pepper and cinnamon are grown.',
                null, 'Spice farmer, Thekkady', '2 hours', false, ['Walk among cardamom and pepper vines', 'Learn how spices are dried and graded', 'Buy fresh spices from the farm']],
            ['Tiger safari in Ranthambore with a naturalist', 'ranthambore', 'wildlife-and-nature', 'Dry forest, ruined forts and tigers',
                'Morning and afternoon drives in Ranthambore National Park with an expert naturalist who knows the territories of its tigers.',
                null, 'Naturalist, Ranthambore', 'Two days', true, ['Jeep safaris at dawn and dusk', 'An expert naturalist throughout', 'Ruins of Ranthambore Fort']],
            ['A boat on Periyar Lake', 'thekkady', 'wildlife-and-nature', 'Elephants and birds at the water’s edge',
                'A boat on Periyar Lake inside the tiger reserve, looking for elephants, bison and birds along the shore.',
                null, 'Periyar Tiger Reserve', '2 hours', false, ['Boat ride inside the reserve', 'Elephants and birds at the shore', 'Forest and lake views']],
            ['Camel ride into the Sam dunes at sunset', 'jaisalmer', 'wildlife-and-nature', 'The Thar Desert at golden hour',
                'Head out to the Sam dunes in the afternoon for a camel ride and sunset over the desert. Stay the night in a desert camp on request.',
                null, 'Desert camp team, Jaisalmer', 'Afternoon and evening', true, ['Camel ride into the dunes', 'Sunset over the Thar', 'Desert camp overnight on request']],
            ['Monastery morning in Ladakh', 'leh', 'the-himalaya', 'Prayers, butter tea and mountain views',
                'Join morning prayers at a Ladakhi monastery, then walk down to a village for lunch with a local family.',
                null, 'Ladakhi guide', 'Half day', false, ['Morning prayers at a monastery', 'A gentle walk with mountain views', 'Lunch with a village family']],
            ['Evening aarti and a dawn boat on the Ganges', 'varanasi', 'spiritual-india', 'Varanasi at dusk and at first light',
                'Watch the evening Ganga aarti on the ghats, then return at dawn for a boat on the Ganges as the city bathes and prays, with a guide who grew up there.',
                null, 'Varanasi guide', 'Evening and early morning', true, ['The evening Ganga aarti', 'A boat on the Ganges at sunrise', 'The old city’s lanes and temples']],
            ['Pushkar’s ghats at dawn with a priest', 'pushkar', 'spiritual-india', 'Sit by the sacred lake while the town wakes',
                'Before the bazaar opens, a temple priest walks you along the ghats and explains the rituals, with a puja by the water if you wish.',
                null, 'Temple priest, Pushkar', '2 hours', false, ['Walk the ghats at sunrise', 'Rituals explained as they happen', 'The Brahma Temple']],
            ['Bishnoi villages: potters and weavers', 'jodhpur', 'village-and-rural-life', 'A community that has protected wildlife for 500 years',
                'An afternoon in the Bishnoi villages outside Jodhpur, visiting potters and weavers in their homes and workshops.',
                null, 'Bishnoi village host', 'Half day', true, ['Village homes and workshops', 'Potters and weavers at work', 'Antelope and birds near the villages']],
            ['Anegundi village and its crafts collective', 'hampi', 'village-and-rural-life', 'Across the river from Hampi',
                'Cross the Tungabhadra river to the village of Anegundi, with its crafts collective and quiet temples, and explore the boulder landscape by auto-rickshaw.',
                null, 'Anegundi crafts collective', 'Full day', false, ['River crossing to Anegundi', 'The crafts collective', 'Sunset from Matanga Hill']],
            ['A night on a Kerala houseboat', 'alleppey', 'village-and-rural-life', 'Canals, paddy fields and meals cooked on board',
                'Board your private houseboat at Alleppey and cruise the canals past villages, paddy fields and churches, with lunch and dinner cooked on board.',
                null, 'Houseboat crew, Alleppey', 'Overnight', false, ['Private houseboat', 'Village and paddy-field views', 'Kerala meals cooked on board']],
            ['The Taj Mahal at sunrise', 'agra', null, 'Enter as the gates open',
                'Enter the Taj Mahal as the gates open, when the marble is softest and the crowds are thin, with a guide who explains the garden, the calligraphy and the inlay.',
                null, 'Licensed Agra guide', '3 hours', false, ['Entry at opening time', 'The Mughal garden explained', 'Sunset view from Mehtab Bagh the evening before']],
            ['Painted havelis of Mandawa on foot', 'mandawa', null, 'Gods, trains and maharajas on the walls',
                'A late-afternoon walk among havelis painted by the merchant families who built them, with a guide who can read the frescoes.',
                null, 'Local guide, Mandawa', '2 hours', false, ['Painted havelis', 'Fresco stories explained', 'The town at sunset']],
        ];
        foreach ($experiences as $i => [$title, $d, $t, $tag, $summary, $host, $role, $duration, $sig, $highlights]) {
            Experience::updateOrCreate(['slug' => Str::slug($title)], [
                'title' => $title, 'destination_id' => $dest($d), 'theme_id' => $theme($t), 'tagline' => $tag,
                'summary' => $summary, 'description' => '<p>'.e($summary).'</p>',
                'host_name' => $host, 'host_role' => $role, 'duration' => $duration, 'group_size' => 'Private',
                'hero_image' => null, 'is_signature' => $sig, 'is_featured' => $sig, 'highlights' => $highlights, 'sort' => $i,
            ]);
        }
        $exp = fn (string $title) => Experience::where('slug', Str::slug($title))->value('id');

        // One row per day: [title, overnight destination, nights, experiences, text, overnight label]
        $day = fn (string $title, string $d, int $nights, array $exps, string $body, ?string $overnight = null) => [
            'title' => $title, 'destination_id' => $dest($d), 'nights' => $nights,
            'experience_ids' => array_values(array_filter(array_map($exp, $exps))),
            'body' => '<p>'.e($body).'</p>',
            'stay' => $overnight ?? ($nights ? Destination::where('slug', $d)->value('name') : null),
            'meals' => null,
        ];

        $included = '<ul><li>Hand-picked hotels and heritage stays, with daily breakfast</li><li>Private air-conditioned car with an experienced driver throughout</li><li>Local licensed guides for sightseeing, in English (Italian on request)</li><li>Entry fees to the monuments named in the itinerary</li><li>The experiences listed in the day-by-day</li><li>Airport and station meet-and-greet and transfers</li><li>One India Chalk contact on WhatsApp, 24/7</li><li>All applicable taxes (GST)</li></ul>';
        $excluded = '<ul><li>International flights and Indian e-Visa fees</li><li>Travel insurance (required)</li><li>Lunches and dinners, unless listed</li><li>Camera and video fees at monuments</li><li>Tips for guides and drivers</li><li>Personal expenses</li></ul>';

        $journeys = [
            [
                'title' => 'The Golden Triangle, Up Close', 'slug' => 'golden-triangle-up-close', 'theme' => null, 'nights' => 6,
                'tagline' => 'Delhi, Agra and Jaipur at an unhurried pace: India’s great Mughal and Rajput monuments, with time to really see them.',
                'route' => 'Delhi → Agra → Fatehpur Sikri → Jaipur → Delhi', 'season' => 'October to March',
                'style' => 'Private car and driver, local guides (Italian-speaking on request)', 'ideal' => 'First-time visitors, or a short trip before going further',
                'summary' => 'In one week you’ll see the Taj Mahal, walk the lanes of Old Delhi and climb the ramparts of Amber Fort, at a pace that leaves time to understand them.',
                'overview' => '<p>The Golden Triangle is where most journeys to India begin, and for good reason. In one week you’ll see the Taj Mahal, walk the lanes of Old Delhi and climb the ramparts of Amber Fort.</p><p>We’ve slowed the classic route down. Two nights in each city leave time for a sunrise at the Taj, a quiet morning in Humayun’s garden tomb and an afternoon with Jaipur’s craftspeople. You’ll leave having understood these places, not just photographed them.</p>',
                'highlights' => ['Sunrise at the Taj Mahal, before the crowds', 'A cycle-rickshaw ride and food walk through Old Delhi’s bazaars', 'Humayun’s Tomb, the garden tomb that inspired the Taj', 'The abandoned Mughal capital of Fatehpur Sikri', 'Amber Fort by jeep, and Jaipur’s City Palace and Jantar Mantar observatory', 'Time with Jaipur’s block printers and gem cutters'],
                'days' => [
                    $day('Arrive in Delhi', 'delhi', 1, [], 'We meet you at the airport and take you to your hotel. Rest after the flight; if you’re up for it, an evening walk at India Gate.'),
                    $day('Old and New Delhi', 'delhi', 1, ['Old Delhi by cycle-rickshaw and street food'], 'Morning in Old Delhi: the Jama Masjid, a cycle-rickshaw through Chandni Chowk, and street-food tastings with your guide. Afternoon at Humayun’s Tomb and the Qutub Minar.'),
                    $day('Delhi to Agra', 'agra', 1, [], 'Drive to Agra (about 4 hours). Visit Agra Fort in the afternoon, then watch the Taj turn gold at sunset from Mehtab Bagh across the river.'),
                    $day('The Taj Mahal at sunrise', 'agra', 1, ['The Taj Mahal at sunrise', 'Pietra dura with Agra’s marble-inlay craftsmen'], 'Enter the Taj Mahal as the gates open, when the marble is softest and the crowds are thin. The rest of the day is slow: the “Baby Taj” (Itimad-ud-Daulah) and a marble-inlay workshop, where the Taj’s pietra dura craft is still practised.'),
                    $day('Fatehpur Sikri to Jaipur', 'jaipur', 1, [], 'Stop at Fatehpur Sikri, Emperor Akbar’s red sandstone city, abandoned after only a few years. Continue to Jaipur (about 5 hours in total).'),
                    $day('Jaipur, the Pink City', 'jaipur', 1, ['Sanganeri block printing with Raj Kumar Pandey'], 'Morning at Amber Fort, reached by jeep. Afternoon at the City Palace, the Jantar Mantar observatory and the Hawa Mahal. End with a visit to a block-printing workshop and the bazaars.'),
                    $day('Jaipur to Delhi, departure', 'delhi', 0, [], 'Drive to Delhi airport (about 5 to 6 hours) for your flight home, or continue to another India Chalk journey.'),
                ],
                'good' => ['The Taj Mahal is closed on Fridays. We plan your days around it.', 'We use jeeps, not elephants, to reach Amber Fort.', 'Dress for monuments and mosques: shoulders and knees covered; we’ll carry scarves.'],
                'mine' => ['Add Ranthambore for a tiger safari (2 nights)', 'Stay in a palace hotel in Jaipur', 'Add a cooking class with a Jaipur family', 'Continue south to Kerala (see From the Taj to the Backwaters)'],
            ],
            [
                'title' => 'The Royal Heart of India', 'slug' => 'the-royal-heart-of-india', 'theme' => null, 'nights' => 14,
                'tagline' => 'Fifteen days through Rajasthan’s painted towns, desert forts and lake palaces, ending at the Taj Mahal.',
                'route' => 'Delhi → Mandawa → Bikaner → Jaisalmer → Jodhpur → Ranakpur → Udaipur → Pushkar → Jaipur → Fatehpur Sikri → Agra → Delhi', 'season' => 'October to March',
                'style' => 'Private car and driver, local guides (Italian-speaking on request)', 'ideal' => 'Travellers who want the depth of Rajasthan in one journey',
                'summary' => 'Rajasthan from the painted havelis of Shekhawati to the golden fort of Jaisalmer, the blue lanes of Jodhpur and the lakes of Udaipur, ending at the Taj Mahal.',
                'overview' => '<p>Rajasthan is the India of maharajas: forts on desert ridges, palaces on lakes and towns painted floor to ceiling. This journey crosses the whole state, from the painted havelis of Shekhawati to the golden fort of Jaisalmer, the blue lanes of Jodhpur and the lakes of Udaipur.</p><p>The days are paced for discovery, not just driving. You’ll ride a camel into the dunes at sunset, watch Udaipur light up from a boat on Lake Pichola, and stand inside the carved marble forest of the Ranakpur temples. The journey ends with the Golden Triangle: Jaipur, Fatehpur Sikri and the Taj Mahal.</p>',
                'highlights' => ['The open-air gallery of Mandawa’s painted havelis', 'Jaisalmer, a living fort in the Thar Desert, and a camel ride into the dunes at sunset', 'Mehrangarh Fort above Jodhpur, the Blue City', 'The marble Jain temples of Ranakpur, with their 1,444 carved pillars', 'Udaipur’s City Palace and a sunset boat on Lake Pichola', 'Sunrise at the Taj Mahal to close the journey'],
                'days' => [
                    $day('Arrive in Delhi', 'delhi', 1, [], 'Airport welcome and transfer to your hotel. Time to rest, or an afternoon at Humayun’s Tomb.'),
                    $day('Into Shekhawati', 'mandawa', 1, ['Painted havelis of Mandawa on foot'], 'Drive to Mandawa (about 6 hours). Late-afternoon walk among havelis painted with gods, trains and maharajas by the merchant families who built them.'),
                    $day('Mandawa to Bikaner', 'bikaner', 1, ['Bikaner’s sweet-makers'], 'Drive to Bikaner (about 3.5 hours). Explore Junagarh Fort, one of Rajasthan’s finest palace interiors, and the old city’s bazaars and sweet shops.'),
                    $day('Across the desert to Jaisalmer', 'jaisalmer', 1, [], 'A long, beautiful drive across the Thar (about 5.5 hours). Evening at the royal cenotaphs of Bada Bagh as the sun sets.'),
                    $day('The golden fort and the dunes', 'jaisalmer', 1, ['Camel ride into the Sam dunes at sunset'], 'Walk inside Jaisalmer Fort, still home to families after 850 years, and the carved Patwon ki Haveli. In the afternoon, head to the Sam dunes for a camel ride and sunset over the desert.', 'Jaisalmer (or a desert camp, on request)'),
                    $day('Jaisalmer to Jodhpur', 'jodhpur', 1, [], 'Drive to Jodhpur (about 5 hours). Evening walk through the blue lanes of the old city and the Clock Tower market.'),
                    $day('Mehrangarh and Bishnoi villages', 'jodhpur', 1, ['Bishnoi villages: potters and weavers'], 'Morning at Mehrangarh Fort and the marble Jaswant Thada. Afternoon in the Bishnoi villages, a community known for protecting wildlife for over 500 years, with a visit to potters and weavers.'),
                    $day('Ranakpur to Udaipur', 'udaipur', 1, [], 'Drive through the Aravalli hills to Ranakpur’s Jain temples, then on to Udaipur (about 6 hours with the visit).'),
                    $day('Udaipur, the city of lakes', 'udaipur', 1, ['Pichwai painting in a Nathdwara studio'], 'Morning at the City Palace and Jagdish Temple; afternoon free for the old city or a miniature-painting workshop. End with a sunset boat ride on Lake Pichola.'),
                    $day('Udaipur to Pushkar', 'pushkar', 1, ['Pushkar’s ghats at dawn with a priest'], 'Drive to Pushkar (about 5 hours). Evening on the ghats of the sacred lake as prayers begin.'),
                    $day('Pushkar to Jaipur', 'jaipur', 1, [], 'Morning visit to the Brahma Temple, one of very few in India, then drive to Jaipur (about 3 hours). Evening in the bazaars.'),
                    $day('Jaipur, the Pink City', 'jaipur', 1, ['Sanganeri block printing with Raj Kumar Pandey'], 'Amber Fort by jeep, the City Palace, the Jantar Mantar observatory and the Hawa Mahal.'),
                    $day('Fatehpur Sikri to Agra', 'agra', 1, [], 'Stop at the Abhaneri stepwell and Fatehpur Sikri, Akbar’s red sandstone city, on the way to Agra (about 6 hours with visits). Sunset over the Taj from Mehtab Bagh.'),
                    $day('The Taj Mahal, then Delhi', 'delhi', 1, ['The Taj Mahal at sunrise'], 'Enter the Taj Mahal at sunrise, visit Agra Fort, and drive to Delhi (about 4 hours). Farewell dinner.'),
                    $day('Departure', 'delhi', 0, [], 'Transfer to Delhi airport for your flight home.'),
                ],
                'good' => ['This is a big journey with several 5 to 6 hour drives; we schedule stops for chai, lunch and photographs.', 'Ranakpur’s temples open to visitors from around midday; leather items aren’t allowed inside.', 'The Taj Mahal is closed on Fridays. We plan your days around it.', 'Desert nights in winter are cold; bring a warm layer.'],
                'mine' => ['Swap Pushkar for Chittorgarh Fort', 'Stay in palace and haveli hotels throughout', 'Add Ranthambore for tigers (2 nights)', 'Add a cooking class in Udaipur'],
            ],
            [
                'title' => 'Temples and the Sacred Ganges', 'slug' => 'temples-and-the-sacred-ganges', 'theme' => 'spiritual-india', 'nights' => 10,
                'tagline' => 'From the Taj Mahal to the carved temples of Khajuraho and the dawn rituals of Varanasi: India’s great monuments and its living faith.',
                'route' => 'Delhi → Jaipur → Agra → Orchha → Khajuraho → Varanasi → Delhi', 'season' => 'October to March',
                'style' => 'Private car and driver, one train and two domestic flights, local guides (Italian-speaking on request)', 'ideal' => 'Travellers drawn to architecture, history and spiritual life',
                'summary' => 'The monuments of the Golden Triangle, then the heartland: Orchha’s forgotten palaces, the sculpted temples of Khajuraho and Varanasi, one of the oldest living cities on earth.',
                'overview' => '<p>This journey joins two Indias. First, the monuments of the Golden Triangle. Then the heartland: the forgotten palaces of Orchha, the sculpted temples of Khajuraho, and Varanasi, one of the oldest living cities on earth.</p><p>In Varanasi you’ll watch the evening aarti on the ghats, drift along the Ganges at dawn as the city bathes and prays, and walk the old lanes with a guide who grew up there. It’s intense, moving and unlike anywhere else.</p>',
                'highlights' => ['Sunrise at the Taj Mahal', 'Amber Fort and Jaipur’s Pink City', 'Orchha’s palaces and royal cenotaphs on the Betwa river', 'The Western Group of temples at Khajuraho, a UNESCO World Heritage Site', 'The Ganga aarti and a dawn boat ride in Varanasi', 'Sarnath, where the Buddha gave his first sermon'],
                'days' => [
                    $day('Arrive in Delhi', 'delhi', 1, [], 'Airport welcome and transfer to your hotel.'),
                    $day('Old and New Delhi', 'delhi', 1, ['Old Delhi by cycle-rickshaw and street food'], 'Cycle-rickshaw and food walk in Old Delhi, the Jama Masjid, then Humayun’s Tomb and the Qutub Minar.'),
                    $day('Delhi to Jaipur', 'jaipur', 1, [], 'Drive to Jaipur (about 5 to 6 hours). Evening in the bazaars around the Hawa Mahal.'),
                    $day('Jaipur', 'jaipur', 1, [], 'Amber Fort by jeep, the City Palace and the Jantar Mantar observatory.'),
                    $day('Fatehpur Sikri to Agra', 'agra', 1, [], 'Drive to Agra (about 5 hours) via Fatehpur Sikri. Sunset over the Taj from Mehtab Bagh.'),
                    $day('The Taj at sunrise, then Orchha', 'orchha', 1, ['The Taj Mahal at sunrise'], 'Enter the Taj Mahal at sunrise. Late morning, take the fast train to Jhansi and drive to Orchha (20 minutes). Evening among the riverside cenotaphs.'),
                    $day('Orchha to Khajuraho', 'khajuraho', 1, [], 'Explore Orchha’s Jahangir Mahal and Raja Mahal, then drive to Khajuraho (about 4.5 hours).'),
                    $day('Khajuraho, then Varanasi', 'varanasi', 1, ['Evening aarti and a dawn boat on the Ganges'], 'Morning at the Western Group of temples, famous for their sculpture. Fly to Varanasi in the afternoon and go straight to the ghats for the evening Ganga aarti.'),
                    $day('Varanasi at dawn', 'varanasi', 1, [], 'A boat on the Ganges at sunrise, then a walk through the old city’s lanes and temples. Afternoon at Sarnath and its museum.'),
                    $day('Varanasi to Delhi', 'delhi', 1, ['Silk weavers of Varanasi'], 'Morning visit to a silk-weaving family, then fly to Delhi.'),
                    $day('Departure', 'delhi', 0, [], 'Transfer to Delhi airport.'),
                ],
                'good' => ['We’ve ordered the route Jaipur, then Agra, so the journey flows east without backtracking.', 'Khajuraho–Varanasi flights don’t run every day. If needed, we adjust the order or use the train.', 'Varanasi is crowded and emotionally intense, especially at the cremation ghats. Your guide will explain what you see and what’s respectful to photograph.', 'The Taj Mahal is closed on Fridays.'],
                'mine' => ['Add a night in Bodhgaya', 'Add a yoga or meditation session in Varanasi', 'Stay in a heritage hotel on the ghats', 'Add Ranthambore for tigers'],
            ],
            [
                'title' => 'Hampi, Temples and Backwaters', 'slug' => 'hampi-temples-and-backwaters', 'theme' => null, 'nights' => 11,
                'tagline' => 'South India from palace to ruin to river: Mysore, three unhurried days in Hampi, Portuguese Goa and the backwaters of Kerala.',
                'route' => 'Bengaluru → Mysore → Hampi → Goa → Kochi → Alleppey backwaters → Kochi', 'season' => 'October to March',
                'style' => 'Private car and driver, one overnight train and one domestic flight, local guides (Italian-speaking on request)', 'ideal' => 'Second-time visitors, and anyone who loves ruins, landscape and slower travel',
                'summary' => 'Three unhurried days in Hampi, capital of the Vijayanagara Empire, with Mysore’s palace, the churches of Old Goa and a night on a Kerala houseboat.',
                'overview' => '<p>The south is a different India: greener, slower, and full of surprises. Hampi, capital of the Vijayanagara Empire, is the heart of this journey. Its temples and royal ruins lie scattered across a landscape of giant boulders and banana groves, and it deserves time.</p><p>Around it, we’ve added the palace city of Mysore, the Baroque churches and Latin quarter of Goa, and Kerala’s Fort Kochi and backwaters, where you’ll spend a night on a traditional houseboat.</p>',
                'highlights' => ['Mysore Palace and the Devaraja flower and spice market', 'Three days in Hampi, a UNESCO World Heritage Site: Virupaksha Temple, the Vittala Temple and its Stone Chariot, the Royal Enclosure', 'Sunset from Hemakuta Hill among the boulders', 'The village of Anegundi across the river, and its crafts collective', 'The churches of Old Goa and the Latin quarter of Fontainhas', 'A night on a houseboat in Kerala’s backwaters'],
                'days' => [
                    $day('Arrive in Bengaluru', 'bengaluru', 1, [], 'Airport welcome and transfer to your hotel.'),
                    $day('Bengaluru to Mysore', 'mysore', 1, [], 'Drive to Mysore (about 3.5 hours), stopping at Srirangapatna, Tipu Sultan’s island fortress. Evening at leisure.'),
                    $day('Mysore', 'mysore', 1, [], 'Mysore Palace, Chamundi Hill and the colours of the Devaraja Market. In the evening, board the overnight train to Hosapete, the station for Hampi.', 'Overnight train (sleeper)'),
                    $day('Arrive in Hampi', 'hampi', 1, [], 'Check in and rest. In the afternoon, the Virupaksha Temple, still in worship after centuries, and sunset from Hemakuta Hill.'),
                    $day('The royal city', 'hampi', 1, [], 'A full day with your guide: the Vittala Temple and its Stone Chariot, the Royal Enclosure, the Lotus Mahal and the Elephant Stables.'),
                    $day('Anegundi and the boulder country', 'hampi', 1, ['Anegundi village and its crafts collective'], 'Cross the Tungabhadra river to the village of Anegundi, with its crafts collective and quiet temples. Explore the boulder landscape by auto-rickshaw; sunset from Matanga Hill for the energetic.'),
                    $day('Hampi to Goa', 'goa', 1, [], 'Drive to Goa (about 7 hours) through the Deccan countryside.'),
                    $day('Portuguese Goa', 'goa', 1, [], 'The Basilica of Bom Jesus and the churches of Old Goa, then the painted lanes of Fontainhas in Panjim. Afternoon on the beach.'),
                    $day('Goa to Kochi', 'kochi', 1, [], 'Fly to Kochi. Afternoon walk through Fort Kochi: the Chinese fishing nets, St Francis Church and the old Dutch and Portuguese houses.'),
                    $day('Kochi', 'kochi', 1, [], 'Mattancherry Palace, the Jewish quarter and the spice warehouses. Evening Kathakali dance performance.'),
                    $day('The backwaters', 'alleppey', 1, ['A night on a Kerala houseboat'], 'Drive to Alleppey (about 1.5 hours) and board your private houseboat. Cruise the canals past villages, paddy fields and churches, with lunch and dinner cooked on board.', 'Houseboat'),
                    $day('Departure', 'kochi', 0, [], 'Disembark after breakfast and transfer to Kochi airport.'),
                ],
                'good' => ['Prefer not to take the night train? We can drive from Mysore to Hampi instead; it’s a full day on the road.', 'Hampi is hot by midday even in winter. We sightsee early and late, with a rest in between.', 'Mysore Palace is illuminated in the evening on Sundays and public holidays; we’ll time your visit if we can.'],
                'mine' => ['End on Goa’s beaches instead of Kerala', 'Add Munnar’s tea hills (2 nights)', 'Add an Ayurveda stay in Kerala', 'Add Badami and Pattadakal near Hampi'],
            ],
            [
                'title' => 'From the Taj to the Backwaters', 'slug' => 'from-the-taj-to-the-backwaters', 'theme' => null, 'nights' => 13,
                'tagline' => 'The monuments of the north, then the tea hills, spice forests and backwaters of Kerala: two Indias in one journey.',
                'route' => 'Delhi → Agra → Fatehpur Sikri → Jaipur → fly to Kochi → Munnar → Thekkady → Alleppey backwaters → Marari beach', 'season' => 'October to March',
                'style' => 'Private car and driver, one domestic flight, local guides (Italian-speaking on request)', 'ideal' => 'A first, longer trip that balances sightseeing with rest',
                'summary' => 'A week among the great monuments of Delhi, Agra and Jaipur, then Kerala: Fort Kochi, tea in Munnar, Periyar, a houseboat and two quiet days by the sea.',
                'overview' => '<p>The perfect first long journey to India. Spend the first week among the great monuments of Delhi, Agra and Jaipur. Then fly south to Kerala, where the pace changes completely.</p><p>In Kerala you’ll walk the old streets of Fort Kochi, sleep among tea plantations in Munnar, look for wildlife in Periyar, and drift through the backwaters on your own houseboat. The journey ends with two quiet days by the sea, with Ayurveda if you like.</p>',
                'highlights' => ['Sunrise at the Taj Mahal', 'Old Delhi by cycle-rickshaw, and Amber Fort above Jaipur', 'Fort Kochi’s Chinese fishing nets and spice warehouses', 'Tea estates and misty hills in Munnar', 'A spice plantation walk and a boat on Periyar Lake', 'A night on a private houseboat, then the beach at Marari'],
                'days' => [
                    $day('Arrive in Delhi', 'delhi', 1, [], 'Airport welcome and transfer to your hotel.'),
                    $day('Old and New Delhi', 'delhi', 1, ['Old Delhi by cycle-rickshaw and street food'], 'Cycle-rickshaw and food walk in Old Delhi, the Jama Masjid, then Humayun’s Tomb and the Qutub Minar.'),
                    $day('Delhi to Agra', 'agra', 1, [], 'Drive to Agra (about 4 hours). Agra Fort, then sunset over the Taj from Mehtab Bagh.'),
                    $day('The Taj, then Jaipur', 'jaipur', 1, ['The Taj Mahal at sunrise'], 'Enter the Taj Mahal at sunrise. Drive to Jaipur via Fatehpur Sikri (about 5 hours in total).'),
                    $day('Jaipur, the Pink City', 'jaipur', 1, ['Sanganeri block printing with Raj Kumar Pandey'], 'Amber Fort by jeep, the City Palace, the Jantar Mantar observatory and the Hawa Mahal, then a block-printing workshop.'),
                    $day('Fly south to Kochi', 'kochi', 1, [], 'Fly to Kochi. Afternoon walk in Fort Kochi, past the Chinese fishing nets and St Francis Church.'),
                    $day('Kochi', 'kochi', 1, [], 'Mattancherry Palace, the Jewish quarter and the spice market. Evening Kathakali performance.'),
                    $day('Into the tea hills', 'munnar', 1, [], 'Drive to Munnar (about 4 hours), climbing past waterfalls and spice gardens.'),
                    $day('Munnar', 'munnar', 1, [], 'Walk through the tea estates and visit a tea factory. Afternoon at Eravikulam National Park, home of the rare Nilgiri tahr (park closes seasonally in spring).'),
                    $day('Munnar to Thekkady', 'thekkady', 1, ['Spice-plantation walk in Thekkady', 'A boat on Periyar Lake'], 'Drive to Thekkady (about 3 hours). Guided spice-plantation walk, and a boat on Periyar Lake to look for elephants and birds.'),
                    $day('The backwaters', 'alleppey', 1, ['A night on a Kerala houseboat'], 'Drive to Alleppey (about 4 hours) and board your private houseboat. Cruise the canals, with meals cooked on board.', 'Houseboat'),
                    $day('Marari beach', 'marari', 1, [], 'Disembark and drive a short way to Marari, a quiet fishing-village beach. Afternoon free.'),
                    $day('Rest by the sea', 'marari', 1, [], 'A free day: swim, cycle through the village, or book an Ayurvedic massage.'),
                    $day('Departure', 'kochi', 0, [], 'Transfer to Kochi airport (about 1.5 hours).'),
                ],
                'good' => ['The flight from Jaipur to Kochi may connect through Delhi or Mumbai, depending on the day.', 'Kerala is warmer and more humid than the north; pack light cotton for the second week.', 'The Taj Mahal is closed on Fridays.'],
                'mine' => ['End in Goa instead of Kerala', 'Replace Marari with a week-long Ayurveda retreat', 'Add Ranthambore for tigers', 'Stay in a palace hotel in Jaipur'],
            ],
        ];

        foreach ($journeys as $i => $j) {
            Itinerary::updateOrCreate(['slug' => $j['slug']], [
                'title' => $j['title'], 'theme_id' => $theme($j['theme']), 'nights' => $j['nights'],
                'route' => $j['route'], 'best_season' => $j['season'], 'ideal_for' => $j['ideal'], 'travel_style' => $j['style'],
                'tagline' => $j['tagline'], 'summary' => $j['summary'], 'overview' => $j['overview'],
                'highlights' => $j['highlights'], 'days' => $j['days'],
                'inclusions' => $included, 'exclusions' => $excluded,
                'good_to_know' => $j['good'], 'make_it_yours' => $j['mine'],
                'hero_image' => null, 'price_from' => null,
                'is_classic' => true, 'is_featured' => true, 'status' => 'published', 'sort' => $i,
            ]);
        }
    }
}
