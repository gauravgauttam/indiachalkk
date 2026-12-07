<?php

namespace App\Http\Controllers;

use App\Mail\NewLeadMail;
use App\Models\Destination;
use App\Models\Experience;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

/** One endpoint for every form on the site: pop-up, enquiry, contact, trip builder, newsletter. */
class LeadController extends Controller
{
    public function store(Request $request)
    {
        // Honeypot: real people never fill this hidden field.
        if ($request->filled('website')) {
            return $this->respond($request, true, 'Thank you.');
        }

        $key = 'lead:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 8)) {
            return $this->respond($request, false, 'Too many submissions from this connection. Try again in a few minutes, or write to '.setting('email', 'contact@indiachalk.com').'.', 429);
        }
        RateLimiter::hit($key, 600);

        $type = $request->input('type', 'enquiry');

        $data = $request->validate([
            'type' => ['nullable', Rule::in(array_keys(Lead::TYPES))],
            'name' => [$type === 'newsletter' ? 'nullable' : 'required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'country' => ['nullable', 'string', 'max:80'],
            'travel_month' => ['nullable', 'string', 'max:40'],
            'nights' => ['nullable', 'integer', 'min:1', 'max:90'],
            'adults' => ['nullable', 'integer', 'min:1', 'max:60'],
            'children' => ['nullable', 'integer', 'min:0', 'max:30'],
            'budget' => ['nullable', 'string', 'max:60'],
            'interests' => ['nullable', 'array'],
            'interests.*' => ['string', 'max:60'],
            'message' => ['nullable', 'string', 'max:5000'],
            'itinerary_id' => ['nullable', 'integer', 'exists:itineraries,id'],
            'experience_id' => ['nullable', 'integer', 'exists:experiences,id'],
            'trip_plan' => ['nullable', 'string', 'max:20000'],
            'source_url' => ['nullable', 'string', 'max:500'],
            'utm' => ['nullable', 'array'],
            'consent' => ['nullable'],
            'heard_about' => ['nullable', 'string', 'max:80'],
            'context' => ['nullable', 'string', 'max:190'],
        ], [
            'name.required' => 'Add your name so we know who to write to.',
            'email.required' => 'Add an email address so we can send your plan.',
            'email.email' => 'That email address looks incomplete. Check it and try again.',
        ]);

        $data['type'] = $type;
        $data['trip_plan'] = $this->cleanPlan($request->input('trip_plan'));
        if ($data['trip_plan'] && empty($data['nights'])) {
            $data['nights'] = collect($data['trip_plan'])->sum('nights');
        }
        $data['utm'] = collect($request->input('utm', []))->only(['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid'])->filter()->all() ?: null;
        $data['consent'] = $request->boolean('consent');
        $data['ip'] = $request->ip();

        $lead = Lead::create($data);

        try {
            Mail::to(config('indiachalk.leads_notify_email'))->send(new NewLeadMail($lead));
        } catch (\Throwable $e) {
            Log::warning('Lead email failed: '.$e->getMessage(), ['lead' => $lead->reference]);
        }

        $message = match ($type) {
            'newsletter' => 'You’re on the list. The next letter from India arrives soon.',
            'builder' => 'Your plan is with our team (reference '.$lead->reference.'). Expect a draft itinerary with hotels and a clear price within 48 hours.',
            default => 'Thank you, '.strtok((string) $lead->name, ' ').'. We’ll reply within 24 hours. Your reference is '.$lead->reference.'.',
        };

        return $this->respond($request, true, $message, 200, $lead->reference);
    }

    /** Accept only known destinations/experiences from the builder JSON. */
    private function cleanPlan(?string $json): ?array
    {
        $plan = json_decode((string) $json, true);
        if (! is_array($plan) || ! $plan) {
            return null;
        }
        $destIds = Destination::pluck('id')->all();
        $expIds = Experience::pluck('id')->all();

        $clean = collect($plan)->take(30)->map(fn ($s) => [
            'destination_id' => (int) ($s['destination_id'] ?? 0),
            'nights' => max(0, min(30, (int) ($s['nights'] ?? 1))),
            'experience_ids' => array_values(array_intersect(array_map('intval', (array) ($s['experience_ids'] ?? [])), $expIds)),
        ])->filter(fn ($s) => in_array($s['destination_id'], $destIds, true))->values()->all();

        return $clean ?: null;
    }

    private function respond(Request $request, bool $ok, string $message, int $status = 200, ?string $reference = null)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => $ok, 'message' => $message, 'reference' => $reference], $ok ? 200 : $status);
        }

        return back()->with($ok ? 'lead_success' : 'lead_error', $message);
    }
}
