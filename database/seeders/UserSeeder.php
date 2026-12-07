<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('ADMIN_PASSWORD');
        if (app()->isProduction() && (! $password || strlen($password) < 12 || $password === 'change-me-now')) {
            throw new \RuntimeException('Set ADMIN_PASSWORD in .env (12+ characters) before seeding the live site.');
        }
        // Never reset the password of an admin who already exists (re-running seeders on live is safe).
        if (User::where('email', env('ADMIN_EMAIL', 'admin@indiachalk.com'))->exists()) {
            return;
        }

        User::create(
            [
                'email' => env('ADMIN_EMAIL', 'admin@indiachalk.com'),
                'name' => 'India Chalk Admin',
                'password' => Hash::make($password ?: 'change-me-now'),
                'role' => 'admin',
            ]
        );
    }
}
