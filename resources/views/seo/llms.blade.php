# {!! setting('site_name', 'India Chalk') !!}

> {!! setting('seo_default_description') !!}

India Chalk ({!! setting('legal_name', 'Kamaai India Chalk Pvt. Ltd.') !!}) is an experiential luxury destination management company (DMC) with offices in Mumbai and Jaipur, India. It plans private, tailor-made journeys across India for independent travellers, travel advisors and incentive groups, built around hosted cultural experiences with named local experts: craftspeople, cooks, priests, historians and musicians.

- Website: {!! url('/') !!}
- Contact: {!! setting('email') !!}, {!! setting('phone') !!}
- Offices: Mumbai (head office) and Jaipur (Rajasthan operations)
- Plan a trip: {!! route('planner') !!} (build an itinerary and send it for a draft itinerary with a clear price within 48 hours)

## Classic journeys
@foreach($journeys as $j)
- [{!! $j->title !!}]({!! $j->url() !!}): {!! $j->nights !!} nights, {!! $j->route !!}. {!! plain($j->summary, 220) !!}
@endforeach

## Hosted experiences
@foreach($experiences as $e)
- [{!! $e->title !!}]({!! $e->url() !!}){!! $e->destination ? ' ('.$e->destination->name.')' : '' !!}: {!! plain($e->summary, 180) !!}
@endforeach

## Destinations
@foreach($destinations as $d)
- [{!! $d->name !!}]({!! $d->url() !!}): {!! $d->tagline !!}{!! $d->best_time ? '. Best time: '.$d->best_time : '' !!}
@endforeach

## Journal (selected)
@foreach($posts as $p)
- [{!! $p->title !!}]({!! $p->url() !!})
@endforeach

## Optional
- [Journal]({!! route('journal.index') !!})
- [About]({!! url('about-us') !!})
- [FAQ]({!! url('faq') !!})
- [Sitemap]({!! route('sitemap') !!})
