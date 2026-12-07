# indiachalk.com — site audit & relaunch plan (30 Nov 2026)

## 1. What is live today

The current site is WordPress (Yoast SEO, Elementor, WooCommerce remnants). Sitemap index:
`post-sitemap1.xml`, `post-sitemap2.xml`, `post-sitemap3.xml`, `page-sitemap.xml`, `product-sitemap.xml`.

| Content | Approx. count | Notes |
| --- | --- | --- |
| Journal posts | 400+ (three post sitemaps, each truncated over 100 URLs in the audit) | Root-level slugs, e.g. `/vagamon-where-endless-greenery-prevails/`. Public REST API is open, so a full import is possible. |
| Pages | 25 | Includes leftovers: `/home-2`, `/home22`, `/home-latest`, `/package-1…4`, `/shop`, `/cart`, `/checkout`, `/my-account`, `/coming-soon`, `/blog-2`, `/submit` |
| Products (itineraries/experiences) | 6 | Three itineraries are copies of one (`the-royal-heart-of-india`, `-copy`, `-copy-copy`); two experiences are Madrid museums |
| Blog categories | 3 linked (Blog, Travel, Travel Stories) | |

## 2. Critical issues found

1. **The home page is set to `noindex, nofollow`.** It is invisible to Google. Fixed in the new build (indexable, with TravelAgency, WebSite and Breadcrumb schema).
2. **Off-brand template content is live:** Balkans copy and a Belgrade photo in the hero, three "Morocco Girls Trip" cards, Madrid museum experiences labelled Jaipur, a Devil's Tower (USA) image, "Cheap Countries / Digital Nomading" tiles.
3. **Duplicate title** "Home Home – India Chalk"; meta description truncated with "[…]".
4. **Dead CTAs:** "All Experiences", "Enquire Now" and "Get in Touch" link to `#`.
5. **Weak contact signals:** only one phone number (+91 86198 41737), no address or email on the home page. The brand guideline lists +91 981 923 9871, contact@indiachalk.com and the Fort, Mumbai HQ. **Confirm which phone number is current** (set in Admin → Site settings).
6. **Image rights risk:** files named `…_Source-Pinterest.jpg`, `…_Source-Dreamstime.jpg`, and `essence-of-rajasthan-4-AlphonSo-Stories.jpg` (apparently from a competitor) appear in the media library. Replace these before they are re-published; the importer copies whatever the post uses.
7. **Non-descriptive links** ("Click here" x4) and logo-only trust badges with no verification links.
8. **Duplicate post** `/top-5-bizarre-temples-in-india-2/` — now 301'd to the original.

## 3. How the new build protects existing SEO

- **Same URLs for every post.** Posts are served at `/{slug}` exactly as before (trailing slash 301s to the clean URL in one hop).
- **Yoast titles and descriptions** are carried into each post's SEO fields by the importer.
- **Redirect map** (seeded, editable in Admin → Redirects):

| Old | New |
| --- | --- |
| `/all-blogs/`, `/blog/`, `/blog-2/`, `/category/blog/` | `/journal` |
| `/category/travel/` | `/journal/category/places` |
| `/category/travel-stories/` | `/journal/category/travel-stories` |
| `/category/{slug}/`, `/tag/{slug}/` (all) | `/journal/category/{slug}`, `/journal/tag/{slug}` (added by the importer) |
| `/packages/itinerary/`, `/package-1…4/`, `/shop/` | `/journeys` |
| `/itinerary/the-royal-heart-of-india/` | `/journeys/the-royal-heart-of-india` |
| `/itinerary/…-copy/`, `/itinerary/…-copy-copy/` | `/journeys/the-artisans-rajasthan`, `/journeys/desert-kingdoms` |
| `/experience/block-printing-sanganeri-experience-with-raj-kumar-pandey/` | `/experiences/sanganeri-block-printing-with-raj-kumar-pandey` |
| Madrid museum experiences, `/types/*` | `/experiences` (filtered by theme where possible) |
| `/home/`, `/home-2/`, `/home22/`, `/home-latest/`, `/coming-soon/` | `/` |
| `/cart/`, `/checkout/` | `/plan-your-trip` |
| `/my-account/`, `/submit/` | `/contact-us` |
| `/team/` | `/about-us` |

- **Kept page URLs:** `/about-us`, `/contact-us`, `/faq`, `/privacy-policy`, `/terms-and-conditions`, `/sustainability`.
- **Migration test:** `php artisan indiachalk:verify-migration` crawls every URL in the old sitemaps against staging and fails on any break or redirect chain.
- **After launch:** every 404 is logged (Admin → Migration & 404s) and can be redirected in one click.

## 4. Content plan for the ~400 legacy posts

The old journal was written for budget and backpacker readers; the new brand is premium experiential travel.
Rather than deleting (which loses links and traffic), the importer tags each post:

- **Keep** — evergreen culture, craft, heritage and destination stories (e.g. Basohli paintings, Chikankari, Patola, Jal Mahal, Toorji ka Jhalra, Orchha, Majuli, Hornbill Festival). These are the brand's best assets for SEO and GEO.
- **Refresh** — strong topic, dated angle (backpacking guides, "2022" posts, traveller trip diaries). Update the intro, add Key takeaways and FAQs, and link to the relevant experience or journey.
- **Consolidate** — off-brand listicles ("50 games for a bus trip", "Get paid to travel", travel apps, Bollywood playlists, COVID updates). Merge the useful parts into a stronger post and 301, or leave live with `noindex`.

Tiers are a first pass by keyword; editors change them per post in the admin.

## 5. Internal linking

- Destination, experience and journey names are auto-linked on first mention inside posts (max 6 per post, never in headings or existing links). Editors can switch it off per post.
- Posts are tagged with the destinations they mention (automatic on import) which powers "Places in this story", "Keep reading" and "Read about Jaipur" blocks on destination pages.
- Every journey links to its destinations and experiences; every experience links to its destination and to journeys that pass through it; destination pages link back to all three.

## 6. GEO (AI search) readiness

- `llms.txt` summarises who India Chalk is, its offices, classic journeys, experiences and destinations, with links.
- `robots.txt` explicitly allows GPTBot, OAI-SearchBot, PerplexityBot, ClaudeBot and Google-Extended.
- Posts support **Key takeaways** (short factual sentences that answer engines quote) and **FAQs** (FAQPage schema).
- Structured data: TravelAgency (both offices), WebSite + SearchAction, BreadcrumbList, BlogPosting (author, dates, word count, `about` destinations), TouristTrip (journeys with ordered stops), TouristAttraction (experiences), TouristDestination (with coordinates), FAQPage.
- Visible "Updated" dates when a post is materially revised.

## 7. What the reference DMCs do well (and what we took)

Reviewed: Alphonso Stories / Distinct Destinations, Creative Travel, SITA (Kuoni), plus Virtuoso-listed India DMCs
(e.g. Amber Tours, Greaves, Peirce & Leslie, Banyan Tours).

| Pattern | Seen at | In the new build |
| --- | --- | --- |
| Organise by experience/theme as well as by place | Alphonso Stories | Themes, destinations and journeys cross-linked; filters on every listing |
| Named hosts and guides as the proof of quality | Alphonso Stories | Host name, role, bio and portrait on every experience; host-led list on the home page |
| "On request" pricing that pushes to conversation | Alphonso Stories, most luxury DMCs | "Price on request" by default, optional "From US$" per journey |
| Tailor-made as the core promise, sample itineraries as starting points | All | Classic five + "Customise this journey" straight into the trip builder |
| Multiple low-friction contact routes (form, WhatsApp, phone) | Alphonso Stories | Inline enquiry band on every page, floating WhatsApp, sticky mobile CTA, timed pop-up |
| Trust signals (reviews, memberships) | All | Testimonials (add real ones), affiliations with verification links |
| Responsible-travel story | Alphonso Stories (Distinct Steps Foundation) | `/sustainability` page with concrete commitments |
| B2B route for travel advisors | Creative Travel, SITA | Contact form "I am a travel advisor" option; FAQ for advisors |

Where India Chalk can lead: none of the reference sites let travellers assemble their own route and send it. The trip builder is the differentiator.

## 8. To do before launch

- [ ] Confirm phone number, Jaipur address and social links (Admin → Site settings)
- [ ] Add licensed Reso and Mundo Sans web fonts to `public/fonts`
- [ ] Replace sample host roles with real host names and portraits; add Kerala/Varanasi photography
- [ ] Add real testimonials (TripAdvisor/Google) and affiliation logos with verification links
- [ ] Have a lawyer approve the draft privacy policy and booking terms; fill in the bracketed deposit and cancellation figures
- [ ] Set up Razorpay (KYC, international payments, auto-capture, webhook) and PayPal (live app, webhook); see README → Payments
- [ ] Add bank transfer details in Admin → Site settings → Payments
- [ ] Remove or replace images with unclear rights (see 2.6)
- [ ] Run the import, localise images, verify migration; then switch DNS and submit the sitemap in Search Console

## 9. Changes made after your review (30 Nov 2026)

- **Copy:** home, about and itinerary copy from your Nov 2026 docs is now the site copy ("India, up close.", trust bar, Why India Chalk, Travel with confidence, How it works, the rangoli name story).
- **Signature journeys:** the five from "India Chalk — Itinerary Pages", day by day: The Golden Triangle, Up Close · The Royal Heart of India (keeps the old URL) · Temples and the Sacred Ganges · Hampi, Temples and Backwaters · From the Taj to the Backwaters. Prices show "Price on request" until public guide prices are set. The B2B net rates in the Italian proposal and cost sheet are not published anywhere on the site.
- **Template content from other countries:** none in the new build. The importer skips any post about another country (e.g. Dubai, Maldives, US museum) and 301s its URL to `/journal`. The Morocco itinerary copies and Madrid museum products redirect to `/journeys` and `/experiences`.
- **Images that may not be ours:** no photos are seeded. The importer drops any image whose file name, alt text or caption points to another source (Pinterest, Dreamstime, Wikipedia, stock sites, credit/source lines, a competitor's name), including featured images. The July 2025 photo batch on the old site is also left out because one file in it is named after Alphonso Stories. The import report lists how many images were removed per post.
- **Headlines fixed on import:** "Jaisamand Lake: World's Oldest Lake" becomes "Jaisamand Lake: Rajasthan's 17th-century 'Ocean of Victory'"; Similipal, Rishikesh and Pune temples get the titles and summaries from the home page copy and are featured on the home page. The family travel-hacks post is marked to consolidate.
- **Visible on Google:** the new home page is indexable (`index, follow`), listed first in the sitemap, with TravelAgency and WebSite structured data. On the live WordPress site, fix it today: Settings → Reading → untick "Discourage search engines", and in Yoast (edit the home page → Advanced) set "Allow search engines to show this page" to Yes.
- **Contact:** Kartik's number +91 98192 39871 is used for phone and WhatsApp everywhere.

## 10. Lead-generation patterns adopted from the reference sites (30 Nov 2026)

Studied alphonsostories.com (home, experiences, a category page, journeys and a journey page). Patterns adapted to India Chalk's brand and words; no copy or design was reused.

| Pattern | Where it lives now |
| --- | --- |
| "Request quote" on every listing card, opening one form that knows what was clicked | `partials/listing-card`, `partials/quote-modal`; saved as lead type "Request a quote" with "Asked about" |
| Experiences filterable by interest, region and city (checkboxes), with sort and a filter count | `/experiences` |
| A landing page for every interest, indexable, with matching journeys | `/experiences/theme/{slug}` (old `?theme=` links 301 here) |
| Journeys filterable by length, region and interest; sort by length | `/journeys` |
| Popular searches (Trips under 10 days, Best for first-timers, Rajasthan, South India) | Journeys page, home page, menu, mobile menu |
| Mega menus with interests, regions, signature journeys and a call to action | Header |
| Contact bar on every page: phone, WhatsApp chat, email, travel partners, reviews | Header (hides on scroll) |
| Journey page tabs with an always-visible "Request a quote" | Journey pages |
| "Enhance your journey": add-on experiences in the places a journey visits | Journey pages |
| Similar journeys with their own quote buttons | Journey and experience pages |
| "How did you hear about us?" on every enquiry form | Saved per lead; shown on the dashboard, lead page, email and CSV export |
| Mid-list call to action ("Want these woven into one trip?") | Experience and journey listings |

## 11. SEO, security, design and payments review (30 Nov 2026)

**SEO and internal links.** A crawler (`php artisan indiachalk:seo-audit`) now checks every page reachable from the home page and the sitemap: titles, descriptions, H1s, canonicals, noindex/sitemap consistency, alt text, thin content, click depth, orphans, broken links and links that pass through redirects. First run: 116 pages, 0 errors, 49 warnings. After fixes: 0 errors, 6 warnings, all content-level (contact, sustainability and three journal categories are short until more stories are published; one post title is 66 characters).

Fixed: trip-builder variants (`?from=`, `?add=`) were indexable duplicates, now noindex; empty journal categories left the sitemap and are noindex; titles over 65 characters drop the "| India Chalk" suffix instead of being cut off; short titles and descriptions now get specific defaults (destinations, categories, pages); duplicate home/FAQ descriptions fixed; empty Jaipur address no longer appears in the Organization schema. Every page is within 3 clicks of the home page, with no broken links and no internal links through redirects.

**Security.** Fixed an open redirect (`//evil.com/`), stored-XSS risk in editor content (sanitiser), SVG uploads, missing security headers, a default admin password in production seeding, CSV formula injection in lead exports, and an unbounded 404 log (pruned weekly).

**Accessibility and design.** axe-core on 13 key pages at desktop, plus overflow checks at phone width: fixed low-contrast labels on dark panels, gold/lime day markers, nested landmarks, heading order, and a horizontal scroll on the trip builder at 390px. Result: no axe violations.

**Payments.** Razorpay and PayPal payment links. See README → Payments.

## 12. Team and partners (30 Nov 2026)

- The team is presented as a boutique collective with no names: heading, two paragraphs, three points and a line of awards and brands, all in Admin → Site settings → Team. It appears on the About page and, in short form, on the home page. Named profiles (Admin → Team) are optional and none are seeded.
- "Recognition & partners" (Admin) holds logos typed as award, membership, partner, collaboration or press, each with a title, one line and a link to the proof. Shown on About (grouped once there are more than 8), on the home page (per-logo switch) and in the footer; awards and memberships also go into the Organization structured data.
- Before launch: verify the exact name and year of every award and brand mentioned, and get written permission for every logo.
