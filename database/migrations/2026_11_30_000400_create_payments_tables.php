<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per payment link sent to a guest (a deposit, a balance, an add-on).
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 32)->unique();
            $t->string('token', 64)->unique();             // the secret part of the /pay/{token} link
            $t->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name')->nullable();
            $t->string('email');
            $t->string('phone', 40)->nullable();
            $t->string('description');                      // shown to the guest, e.g. "30% deposit: Royal Heart of India, March 2027"
            $t->text('details')->nullable();                // optional extra lines shown on the payment page
            $t->decimal('amount', 12, 2);
            $t->string('currency', 3)->default('USD');
            $t->json('methods')->nullable();                // ['razorpay', 'paypal'] offered on this link
            $t->string('status', 16)->default('pending')->index(); // pending, paid, cancelled, refunded
            $t->string('gateway', 16)->nullable();          // how it was paid: razorpay, paypal, offline
            $t->string('gateway_order_id')->nullable()->index();
            $t->string('gateway_payment_id')->nullable()->index();
            $t->string('payer_email')->nullable();
            $t->string('method_detail')->nullable();        // e.g. "card", "upi", "PayPal balance"
            $t->decimal('amount_paid', 12, 2)->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('emailed_at')->nullable();
            $t->timestamp('viewed_at')->nullable();
            $t->text('notes')->nullable();                  // internal only
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        // Audit trail: every gateway call result and webhook, verified or not.
        Schema::create('payment_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('gateway', 16);
            $t->string('event', 80);
            $t->string('external_id')->nullable()->index();  // webhook event id, used to ignore repeats
            $t->boolean('verified')->default(false);
            $t->json('payload')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('payments');
    }
};
