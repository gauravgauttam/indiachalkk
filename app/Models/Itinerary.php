<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Itinerary extends Model
{
    use HasSeo;

    protected $guarded = ['id'];

    protected $casts = [
        'highlights' => 'array',
        'gallery' => 'array',
        'days' => 'array',
        'good_to_know' => 'array',
        'make_it_yours' => 'array',
        'is_classic' => 'boolean',
        'is_featured' => 'boolean',
        'noindex' => 'boolean',
    ];

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published');
    }

    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    public function url(): string
    {
        return route('journeys.show', $this->slug);
    }

    /**
     * The day plan, with destinations and experiences loaded and each stop
     * given its running day numbers ("Days 3–5").
     */
    public function stops(): Collection
    {
        $days = collect($this->days ?? []);
        $destinations = Destination::with('region')->whereIn('id', $days->pluck('destination_id')->filter())->get()->keyBy('id');
        $experiences = Experience::whereIn('id', $days->pluck('experience_ids')->flatten()->filter())->get()->keyBy('id');

        $day = 1;

        return $days->map(function (array $stop) use (&$day, $destinations, $experiences) {
            $nights = max(0, (int) ($stop['nights'] ?? 1));
            $span = max(1, $nights);
            $stop['day_from'] = $day;
            $stop['day_to'] = $day + $span - 1;
            $day += $span;
            $stop['destination'] = $destinations->get((int) ($stop['destination_id'] ?? 0));
            $stop['experiences'] = collect($stop['experience_ids'] ?? [])
                ->map(fn ($id) => $experiences->get((int) $id))->filter()->values();

            return $stop;
        });
    }

    public function days_count(): int
    {
        return $this->nights + 1;
    }

    /** The plan in the shape the trip builder expects (used by "Customise this journey"). */
    public function builderPlan(): array
    {
        // Days are written one per row; consecutive days in the same place become one stop.
        $plan = [];
        foreach ($this->days ?? [] as $s) {
            $dest = (int) ($s['destination_id'] ?? 0);
            if (! $dest) {
                continue;
            }
            $nights = (int) ($s['nights'] ?? 1);
            $exps = array_map('intval', $s['experience_ids'] ?? []);
            $last = count($plan) - 1;
            if ($last >= 0 && $plan[$last]['destination_id'] === $dest) {
                $plan[$last]['nights'] += $nights;
                $plan[$last]['experience_ids'] = array_values(array_unique(array_merge($plan[$last]['experience_ids'], $exps)));
            } else {
                $plan[] = ['destination_id' => $dest, 'nights' => $nights, 'experience_ids' => $exps];
            }
        }

        // A last row with no overnight (departure day) shouldn't become its own stop.
        return array_values(array_filter($plan, fn ($s, $i) => $s['nights'] > 0 || $i < count($plan) - 1, ARRAY_FILTER_USE_BOTH));
    }
}
