<?php

namespace Database\Seeders;

use App\Models\BlogCategory;
use App\Models\Destination;
use App\Models\Experience;
use App\Models\Post;
use Illuminate\Database\Seeder;

/**
 * Editorial categories plus three starter stories that show every journal
 * feature (takeaways, FAQs, table of contents, auto-linking). The ~400 legacy
 * posts come in with `php artisan indiachalk:import-wordpress`.
 */
class JournalSeeder extends Seeder
{
    public function run(): void
    {
        $cats = [
            ['Crafts & makers', 'crafts-makers', 'The people and techniques behind India’s living crafts.'],
            ['Places', 'places', 'Cities, valleys and villages, written by people who have been.'],
            ['Travel stories', 'travel-stories', 'First-hand journeys from travellers in the India Chalk community.'],
            ['Festivals & rituals', 'festivals-rituals', 'When to go, what it means and how to be a good guest.'],
            ['Planning India', 'planning-india', 'Practical answers for planning a trip to India.'],
        ];
        foreach ($cats as $i => [$name, $slug, $desc]) {
            BlogCategory::updateOrCreate(['slug' => $slug], ['name' => $name, 'description' => $desc, 'sort' => $i]);
        }
        $cat = fn ($slug) => BlogCategory::where('slug', $slug)->value('id');

        $posts = [
            [
                'title' => 'Sanganeri block printing: a guide to Jaipur’s living textile craft',
                'slug' => 'sanganeri-block-printing-guide',
                'cat' => 'crafts-makers',
                'image' => null,
                'excerpt' => 'How hand-block printing works in Sanganer, what makes it different from Bagru, and how to visit a working family workshop near Jaipur.',
                'takeaways' => "Sanganer is a printing town about 16 km south of Jaipur's old city.\nSanganeri prints use fine floral motifs on a white or pale ground; nearby Bagru is known for darker, earth-dyed grounds.\nA single design can need several hand-carved teak blocks, one for each colour.\nThe best time to visit a workshop is the morning, when printing tables are busiest.",
                'faqs' => [
                    ['question' => 'How far is Sanganer from Jaipur?', 'answer' => 'About 16 km south of the old city, roughly 40 minutes by car depending on traffic.'],
                    ['question' => 'Can I try block printing myself?', 'answer' => 'Yes. India Chalk arranges private sessions with master printer Raj Kumar Pandey, where you carve, dye and print your own piece.'],
                    ['question' => 'What is the difference between Sanganeri and Bagru prints?', 'answer' => 'Sanganeri prints are delicate and usually on light grounds; Bagru prints use mud-resist and natural dyes for darker, earthier backgrounds.'],
                ],
                'body' => '<p>Long before Jaipur was pink, the printers of Sanganer were making cloth for the courts of Rajasthan. Today the town is one of the few places where you can still watch a design go from carved teak block to finished fabric in a single morning.</p>
<h2>What makes Sanganeri printing distinctive</h2><p>Sanganeri prints are known for small, precise floral motifs on a white or pale ground. The printers, known as chippas, work along long padded tables, stamping each block by hand and lining up every repeat by eye.</p>
<h2>From block to cloth</h2><p>Each colour needs its own block. A carver may spend days on a single one. The cloth is washed, printed colour by colour, dried in the sun and washed again to fix the dye.</p><ul><li>Carving the teak blocks</li><li>Preparing natural and fast dyes</li><li>Printing the outline, then filling colours</li><li>Washing and sun-drying</li></ul>
<h2>Visiting a workshop</h2><p>Mornings are best. In Jaipur we work with master printer Raj Kumar Pandey, whose family has printed in Sanganer for generations. You can add a session to The Golden Triangle, Up Close or The Royal Heart of India.</p>
<h2>Buying responsibly</h2><p>Buy directly from the workshop where possible, ask whether dyes are natural or synthetic, and expect slight irregularities: they are the mark of the hand.</p>',
                'destinations' => ['jaipur'], 'experiences' => ['sanganeri-block-printing-with-raj-kumar-pandey'], 'featured' => true,
            ],
            [
                'title' => 'When to visit Rajasthan: a month-by-month guide',
                'slug' => 'when-to-visit-rajasthan',
                'cat' => 'planning-india',
                'image' => null,
                'excerpt' => 'The best months for Rajasthan, when the desert festivals fall, and how to plan around heat and monsoon.',
                'takeaways' => "October to March is the most comfortable time to visit Rajasthan.\nDecember and January nights in the Thar desert can drop close to freezing.\nApril to June is very hot, with daytime temperatures often above 40°C.\nThe monsoon (July to September) turns the Aravalli hills green and brings fewer visitors to Udaipur.",
                'faqs' => [
                    ['question' => 'What is the best month to visit Rajasthan?', 'answer' => 'November and February offer warm days and cool nights, with fewer crowds than the December holidays.'],
                    ['question' => 'Is Rajasthan too hot in summer?', 'answer' => 'April to June is very hot. If you travel then, plan early mornings and evenings and favour Udaipur and Mount Abu.'],
                ],
                'body' => '<p>Rajasthan rewards good timing. The same fort that feels gentle in November can be punishing in May.</p>
<h2>October to March: the season</h2><p>Clear skies, warm days and cool evenings make this the classic time for Jaipur, Jodhpur and Udaipur. December and January are busiest; book stays early.</p>
<h2>Desert nights</h2><p>In Jaisalmer, winter nights can be cold. A dinner in the dunes is magical, but bring a warm layer.</p>
<h2>Summer and monsoon</h2><p>From April the heat builds. The monsoon brings green hills around Udaipur and dramatic skies, and fewer travellers.</p>
<h2>Festivals worth planning around</h2><p>Pushkar’s camel fair falls around the Kartik full moon (usually November). Holi arrives in March. Ask us which dates match your trip.</p>',
                'destinations' => ['jaipur', 'jaisalmer', 'udaipur', 'pushkar'], 'experiences' => [], 'featured' => false,
            ],
            [
                'title' => 'A morning on the ghats of Pushkar',
                'slug' => 'a-morning-on-the-ghats-of-pushkar',
                'cat' => 'festivals-rituals',
                'image' => null,
                'excerpt' => 'What happens on Pushkar’s ghats before the town wakes, and how to visit respectfully.',
                'takeaways' => "Pushkar Lake is surrounded by 52 ghats.\nRemove your shoes before stepping onto the ghats.\nAsk before photographing people at prayer.\nThe hour after sunrise is the quietest time to visit.",
                'faqs' => [
                    ['question' => 'Can visitors take part in a puja at Pushkar?', 'answer' => 'Yes, with a priest. India Chalk arranges a private lakeside puja with a temple priest, explained as it happens.'],
                ],
                'body' => '<p>At six in the morning Pushkar belongs to its priests, its pilgrims and its pigeons.</p><h2>The ghats</h2><p>Fifty-two stone ghats step down to the lake. Each has its own story and its own families of priests.</p><h2>Being a good guest</h2><ul><li>Shoes off on the ghats</li><li>Ask before photographing</li><li>Agree any offering in advance</li></ul><h2>How we do it</h2><p>On Pushkar’s ghats at dawn with a priest, a Brahmin host explains each ritual and offers a private puja by the water, before breakfast in a haveli courtyard.</p>',
                'destinations' => ['pushkar'], 'experiences' => ['pushkars-ghats-at-dawn-with-a-priest'], 'featured' => false,
            ],
        ];

        foreach ($posts as $i => $p) {
            $post = Post::updateOrCreate(['slug' => $p['slug']], [
                'title' => $p['title'], 'blog_category_id' => $cat($p['cat']), 'featured_image' => $p['image'],
                'featured_image_alt' => $p['title'], 'excerpt' => $p['excerpt'], 'body' => $p['body'],
                'key_takeaways' => $p['takeaways'], 'faqs' => $p['faqs'], 'status' => 'published',
                'published_at' => now()->subDays(3 + $i * 9), 'author_name' => 'India Chalk', 'is_featured' => $p['featured'],
            ]);
            $post->destinations()->sync(Destination::whereIn('slug', $p['destinations'])->pluck('id'));
            $post->experiences()->sync(Experience::whereIn('slug', $p['experiences'])->pluck('id'));
        }
    }
}
