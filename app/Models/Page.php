<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasSeo;

    protected $guarded = ['id'];

    protected $casts = ['noindex' => 'boolean', 'show_in_footer' => 'boolean'];

    public function url(): string
    {
        return url($this->slug);
    }

    protected function seoDescriptionSuffix(): ?string
    {
        return 'India Chalk designs private, experience-led journeys across India from Mumbai and Jaipur';
    }
}
