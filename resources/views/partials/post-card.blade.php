<a class="card {{ !empty($feature) ? 'card--feature' : '' }}" href="{{ $post->url() }}">
    <div class="card__media">
        <img src="{{ img($post->featured_image) }}" alt="{{ $post->featured_image_alt ?: $post->title }}" loading="lazy" width="600" height="450">
    </div>
    <div style="display:grid;gap:10px">
        <div class="meta">
            @if($post->category)<span>{{ $post->category->name }}</span>@endif
            <span>{{ $post->reading_minutes }} min read</span>
        </div>
        <h3>{{ $post->title }}</h3>
        @if(!empty($feature) || !empty($showExcerpt))<p>{{ \Illuminate\Support\Str::limit($post->excerpt, 180) }}</p>@endif
    </div>
</a>
