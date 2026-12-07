<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "How did you hear about us?" and what the visitor asked a quote for. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $t) {
            $t->string('heard_about')->nullable()->after('message');
            $t->string('context')->nullable()->after('heard_about'); // e.g. "Journey: The Royal Heart of India"
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $t) {
            $t->dropColumn(['heard_about', 'context']);
        });
    }
};
