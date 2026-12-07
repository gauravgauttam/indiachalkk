<a class="card" href="{{ $experience->url() }}">
    <div class="card__media">
        <img src="{{ img($experience->hero_image) }}" alt="{{ $experience->title }}" loading="lazy" width="600" height="450">
        @if($experience->destination)
            <span class="card__chip" style="--c: {{ $experience->destination->color() }}"><i></i>{{ $experience->destination->name }}</span>
        @endif
    </div>
    <h3>{{ $experience->title }}</h3>
    <p>{{ $experience->tagline }}</p>
    <div class="meta">
        @if($experience->host_name || $experience->host_role)<span>With {{ $experience->host_name ?: \Illuminate\Support\Str::lcfirst($experience->host_role) }}</span>@endif
        @if($experience->duration)<span>{{ $experience->duration }}</span>@endif
    </div>
</a>
