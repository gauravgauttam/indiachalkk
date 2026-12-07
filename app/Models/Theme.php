<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Theme extends Model
{
    use HasSeo;

    protected $guarded = ['id'];

    protected $casts = ['noindex' => 'boolean'];

    public function experiences(): HasMany
    {
        return $this->hasMany(Experience::class)->where('status', 'published')->orderBy('sort');
    }

    public function itineraries(): HasMany
    {
        return $this->hasMany(Itinerary::class)->where('status', 'published');
    }

    protected function defaultSeoTitle(): ?string
    {
        return $this->name.' experiences in India';
    }
}
