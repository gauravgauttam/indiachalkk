<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    use HasSeo;

    protected $guarded = ['id'];

    protected $casts = ['noindex' => 'boolean'];

    public function destinations(): HasMany
    {
        return $this->hasMany(Destination::class)->orderBy('sort')->orderBy('name');
    }
}
