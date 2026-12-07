<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Destination extends Model
{
    use HasSeo;

    protected $guarded = ['id'];

    protected $casts = [
        'gallery' => 'array',
        'is_featured' => 'boolean',
        'in_builder' => 'boolean',
        'noindex' => 'boolean',
    ];

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(Experience::class)->where('status', 'published')->orderBy('sort');
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class)->published();
    }

    public function url(): string
    {
        return route('destinations.show', $this->slug);
    }

    public function color(): string
    {
        return $this->region?->color ?? '#D39F4C';
    }

    /** Classic journeys whose day plan passes through this destination. */
    public function itineraries()
    {
        return Itinerary::published()->get()->filter(
            fn (Itinerary $i) => collect($i->days ?? [])->pluck('destination_id')->map('intval')->contains($this->id)
        );
    }

    protected function defaultSeoTitle(): ?string
    {
        return $this->name.' private tours and experiences';
    }

    protected function seoDescriptionSuffix(): ?string
    {
        return 'Hosted experiences, private journeys'.($this->best_time ? ' and the best time to visit ('.$this->best_time.')' : '').', planned by India Chalk';
    }
}
