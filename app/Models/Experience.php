<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Experience extends Model
{
    use HasSeo;

    protected $guarded = ['id'];

    protected $casts = [
        'highlights' => 'array',
        'gallery' => 'array',
        'is_signature' => 'boolean',
        'is_featured' => 'boolean',
        'in_builder' => 'boolean',
        'noindex' => 'boolean',
    ];

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class)->published();
    }

    public function url(): string
    {
        return route('experiences.show', $this->slug);
    }

    protected function seoDescriptionSuffix(): ?string
    {
        return 'A private, hosted experience'.($this->destination ? ' in '.$this->destination->name : '').' that you can add to any India Chalk journey';
    }
}
