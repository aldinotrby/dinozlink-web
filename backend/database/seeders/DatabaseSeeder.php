<?php

namespace Database\Seeders;

use App\Models\ReservedSlug;
use App\Models\Setting;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ((array) config('dinozlink.defaults', []) as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => (string) $value]);
        }

        foreach ((array) config('dinozlink.reserved_slugs', []) as $slug) {
            ReservedSlug::query()->firstOrCreate(['slug' => strtolower((string) $slug)]);
        }

        $adminEmail = env('ADMIN_EMAIL');
        $adminPassword = env('ADMIN_PASSWORD');
        if (! $adminEmail || ! $adminPassword) {
            $this->command?->warn('ADMIN_EMAIL/ADMIN_PASSWORD belum diisi; seeder admin dilewati.');

            return;
        }

        $admin = User::query()->updateOrCreate(
            ['email' => strtolower($adminEmail)],
            [
                'name' => env('ADMIN_NAME', 'Admin DinozLink'),
                'password' => Hash::make($adminPassword),
                'role' => 'admin',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        app(WalletService::class)->ensureWallet($admin);
        $this->command?->info('Admin DinozLink siap: '.$admin->email);
    }
}
