<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Payment extends Model
{
    public const STATUSES = ['pending' => 'Awaiting payment', 'paid' => 'Paid', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded'];

    public const GATEWAYS = ['razorpay' => 'Card, UPI or netbanking (Razorpay)', 'paypal' => 'PayPal', 'offline' => 'Bank transfer or other'];

    /** Currencies with no minor unit would need special handling; all of ours use 2 decimals. */
    public const SYMBOLS = ['USD' => 'US$', 'EUR' => '€', 'GBP' => '£', 'AUD' => 'A$', 'CAD' => 'C$', 'SGD' => 'S$', 'INR' => '₹'];

    protected $guarded = ['id'];

    protected $casts = [
        'methods' => 'array',
        'amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'paid_at' => 'datetime',
        'expires_at' => 'datetime',
        'emailed_at' => 'datetime',
        'viewed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Payment $p) {
            $p->reference ??= 'ICP-'.now()->format('ym').'-'.Str::upper(Str::random(5));
            $p->token ??= Str::lower(Str::random(40));
            $p->currency = strtoupper($p->currency ?: config('payments.default_currency'));
        });
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(PaymentEvent::class)->latest('id');
    }

    public function url(): string
    {
        return route('pay.show', $this->token);
    }

    /** Amount in the smallest unit (paise, cents) as the gateways expect. */
    public function minorAmount(): int
    {
        return (int) round((float) $this->amount * 100);
    }

    public function formatted(?string $amount = null): string
    {
        $value = (float) ($amount ?? $this->amount);
        $decimals = fmod($value, 1) ? 2 : 0;
        $text = number_format($value, $decimals);
        if ($this->currency === 'INR') {
            // Indian grouping: 1,50,000 rather than 150,000.
            [$int, $dec] = array_pad(explode('.', number_format($value, $decimals, '.', '')), 2, null);
            $last3 = substr($int, -3);
            $rest = substr($int, 0, -3);
            $text = ($rest !== '' ? preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).',' : '').$last3.($dec !== null ? '.'.$dec : '');
        }

        return (self::SYMBOLS[$this->currency] ?? $this->currency.' ').$text;
    }

    public function isExpired(): bool
    {
        return $this->status === 'pending' && $this->expires_at && $this->expires_at->isPast();
    }

    public function isPayable(): bool
    {
        return $this->status === 'pending' && ! $this->isExpired();
    }

    /** Gateways this link offers that are configured and accept its currency. */
    public function availableMethods(): array
    {
        $chosen = $this->methods ?: array_keys(self::GATEWAYS);

        return array_values(array_filter(['razorpay', 'paypal'], fn ($g) => in_array($g, $chosen, true) && self::gatewayReady($g, $this->currency)));
    }

    public static function gatewayReady(string $gateway, ?string $currency = null): bool
    {
        $c = config('payments.'.$gateway);
        $keys = $gateway === 'razorpay' ? ($c['key_id'] && $c['key_secret']) : ($c['client_id'] && $c['client_secret']);

        return $keys && (! $currency || in_array(strtoupper($currency), $c['currencies'], true));
    }

    public static function testMode(): bool
    {
        return str_starts_with((string) config('payments.razorpay.key_id'), 'rzp_test_')
            || (config('payments.paypal.client_id') && config('payments.paypal.mode') !== 'live');
    }

    public function statusLabel(): string
    {
        return $this->isExpired() ? 'Link expired' : (self::STATUSES[$this->status] ?? $this->status);
    }
}
