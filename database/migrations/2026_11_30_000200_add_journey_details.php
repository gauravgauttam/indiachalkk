<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fields from the itinerary page template: travel style, "Good to know" and "Make it yours". */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('itineraries', function (Blueprint $t) {
            $t->string('travel_style')->nullable()->after('pace');
            $t->json('good_to_know')->nullable()->after('exclusions');
            $t->json('make_it_yours')->nullable()->after('good_to_know');
            $t->string('price_note')->nullable()->after('price_from');
        });
    }

    public function down(): void
    {
        Schema::table('itineraries', function (Blueprint $t) {
            $t->dropColumn(['travel_style', 'good_to_know', 'make_it_yours', 'price_note']);
        });
    }
};
