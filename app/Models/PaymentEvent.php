<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentEvent extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['payload' => 'array', 'verified' => 'boolean'];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public static function log(?Payment $payment, string $gateway, string $event, array $payload = [], bool $verified = false, ?string $externalId = null): self
    {
        return self::create([
            'payment_id' => $payment?->id,
            'gateway' => $gateway,
            'event' => $event,
            'external_id' => $externalId,
            'verified' => $verified,
            'payload' => $payload,
        ]);
    }
}
