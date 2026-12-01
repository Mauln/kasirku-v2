<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AdminUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $defaultEmail = (string) env('SEED_ADMIN_EMAIL', 'superadmin@kasirku.local');
        $defaultPassword = (string) env('SEED_ADMIN_PASSWORD', 'KasirkuDev#2026!');

        AdminUser::query()->firstOrCreate(
            ['email' => $defaultEmail],
            [
                'name' => 'Super Admin Kasirku',
                'password_hash' => Hash::make($defaultPassword),
                'role' => 'super_admin',
                'is_active' => true,
            ],
        );
    }
}
