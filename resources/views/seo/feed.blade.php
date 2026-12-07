{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
    <title>{{ setting('site_name', 'India Chalk') }} journal</title>
    <link>{{ route('journal.index') }}</link>
    <atom:link href="{{ route('feed') }}" rel="self" type="application/rss+xml"/>
    <description>Stories of India's crafts, places and rituals from India Chalk.</description>
    <language>en-in</language>
@foreach($posts as $p)
    <item>
        <title>{{ $p->title }}</title>
        <link>{{ $p->url() }}</link>
        <guid isPermaLink="true">{{ $p->url() }}</guid>
        @if($p->published_at)<pubDate>{{ $p->published_at->toRfc2822String() }}</pubDate>@endif
        <description>{{ plain($p->excerpt ?: $p->body, 300) }}</description>
    </item>
@endforeach
</channel>
</rss>
