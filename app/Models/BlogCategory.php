<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BlogCategory extends Model
{
    use HasSeo;

    protected $guarded = ['id'];

    protected $casts = ['noindex' => 'boolean'];

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function url(): string
    {
        return route('journal.category', $this->slug);
    }

    protected function seoDescriptionSuffix(): ?string
    {
        return 'Stories and practical guides from the India Chalk team and our travellers, with ideas to add to a private journey';
    }
}
