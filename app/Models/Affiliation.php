<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A logo in "Recognition & partners": membership, award, partner, collaboration or press mention. */
class Affiliation extends Model
{
    /** Plural headings used on the About page, in display order. */
    public const TYPES = [
        'award' => 'Awards and recognition',
        'membership' => 'Memberships',
        'partner' => 'Partners',
        'collaboration' => 'Collaborations',
        'press' => 'As featured in',
    ];

    protected $guarded = ['id'];

    protected $casts = ['show_on_home' => 'boolean'];

    public function typeLabel(): string
    {
        return [
            'award' => 'Award', 'membership' => 'Member', 'partner' => 'Partner',
            'collaboration' => 'Collaboration', 'press' => 'Press',
        ][$this->type] ?? 'Partner';
    }

    /** External links open in a new tab; nofollow for paid/partner listings is a common, safe default. */
    public function rel(): string
    {
        return in_array($this->type, ['partner', 'collaboration'], true) ? 'noopener sponsored' : 'noopener';
    }
}
