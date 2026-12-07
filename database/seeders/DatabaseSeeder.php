<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            UserSeeder::class,
            TravelSeeder::class,
            JournalSeeder::class,
            SiteSeeder::class,
            RedirectSeeder::class,
        ]);
    }
}
