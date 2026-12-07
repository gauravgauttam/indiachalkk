<a class="journey-stamp" href="{{ $journey->url() }}">
    <div class="stamp stamp--lg">
        <div class="stamp__inner">
            <img src="{{ img($journey->hero_image) }}" alt="{{ $journey->title }}" loading="lazy" width="640" height="800">
            <span class="denom"><b>{{ $journey->nights }}</b><small>nights</small></span>
            <span class="stamp-label">India</span>
        </div>
    </div>
    <div>
        <h3>{{ $journey->title }}</h3>
        <p>{{ $journey->route }}</p>
    </div>
</a>
