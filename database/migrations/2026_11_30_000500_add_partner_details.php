<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Affiliations become "Recognition & partners": memberships, awards, partners, collaborations, press.
        Schema::table('affiliations', function (Blueprint $t) {
            $t->string('type', 20)->default('partner')->after('name');
            $t->string('description', 160)->nullable()->after('type');
            $t->boolean('show_on_home')->default(true)->after('url');
        });
    }

    public function down(): void
    {
        Schema::table('affiliations', fn (Blueprint $t) => $t->dropColumn(['type', 'description', 'show_on_home']));
    }
};
