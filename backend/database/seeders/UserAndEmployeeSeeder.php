<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserAndEmployeeSeeder extends Seeder
{
    /**
     * Seed the administrator account.
     *
     * Credentials come from ADMIN_EMAIL / ADMIN_PASSWORD in .env. When no
     * password is set, a strong random one is generated and printed once.
     * An existing admin is never overwritten.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@example.com');

        if (User::where('email', $email)->exists()) {
            $this->command?->info("Admin {$email} already exists, password unchanged.");
            return;
        }

        $configured = env('ADMIN_PASSWORD');
        $password = $configured ?: Str::password(20);

        User::create([
            'email' => $email,
            'name' => 'مدير النظام',
            'password' => Hash::make($password),
            'role' => UserRole::ADMIN,
            'is_active' => true,
        ]);

        $this->command?->info("✅ Admin created: {$email}");

        if (! $configured) {
            $this->command?->line("   Password: {$password}");
            $this->command?->warn('   ⚠️  Shown only once. Store it safely or set ADMIN_PASSWORD in .env.');
        }
    }
}
