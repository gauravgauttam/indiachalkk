<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Lead extends Model
{
    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'proposal' => 'Proposal sent', 'won' => 'Booked', 'lost' => 'Closed'];

    public const TYPES = ['popup' => 'Timed pop-up', 'quote' => 'Request a quote', 'enquiry' => 'Enquiry', 'contact' => 'Contact page', 'builder' => 'Trip builder', 'newsletter' => 'Newsletter'];

    public const HEARD_ABOUT = ['Google search', 'Instagram', 'Facebook', 'Friend or family', 'Travel advisor or agent', 'TripAdvisor', 'ChatGPT or another AI assistant', 'Travel article or blog', 'Travelled with us before', 'Other'];

    protected $guarded = ['id'];

    protected $casts = [
        'interests' => 'array',
        'trip_plan' => 'array',
        'utm' => 'array',
        'consent' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Lead $lead) {
            $lead->reference ??= 'IC-'.now()->format('ym').'-'.Str::upper(Str::random(4));
        });
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    public function itinerary(): BelongsTo
    {
        return $this->belongsTo(Itinerary::class);
    }

    public function experience(): BelongsTo
    {
        return $this->belongsTo(Experience::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** The builder plan with destination/experience names, for admin and emails. */
    public function planStops(): Collection
    {
        $plan = collect($this->trip_plan ?? []);
        $destinations = Destination::whereIn('id', $plan->pluck('destination_id'))->get()->keyBy('id');
        $experiences = Experience::whereIn('id', $plan->pluck('experience_ids')->flatten())->get()->keyBy('id');

        return $plan->map(fn ($s) => [
            'destination' => $destinations->get($s['destination_id'] ?? 0)?->name ?? 'Unknown stop',
            'nights' => (int) ($s['nights'] ?? 0),
            'experiences' => collect($s['experience_ids'] ?? [])->map(fn ($id) => $experiences->get($id)?->title)->filter()->values()->all(),
        ]);
    }
}
