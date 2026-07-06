<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = env('SEED_USER_PASSWORD');

        if (app()->environment('production') && blank($defaultPassword)) {
            throw new \RuntimeException('Set SEED_USER_PASSWORD before seeding users in production.');
        }

        $password = Hash::make($defaultPassword ?: 'password123');

        $adminIdentity = ['email' => env('SEED_ADMIN_EMAIL', 'admin@martinis.com')];
        $adminData = [
            'name' => env('SEED_ADMIN_NAME', 'System Admin'),
            'password' => $password,
            'role' => 'admin',
        ];

        if (app()->environment('production')) {
            User::firstOrCreate($adminIdentity, $adminData);
        } else {
            User::updateOrCreate($adminIdentity, $adminData);
        }

        if (app()->environment('production')) {
            return;
        }

        User::updateOrCreate(
            ['email' => 'manager@martinis.com'],
            [
                'name' => 'Manager',
                'phone' => '09170000001',
                'password' => $password,
                'role' => 'management',
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff1@martinis.com'],
            [
                'name' => 'Marian',
                'phone' => '09170000002',
                'password' => $password,
                'role' => 'staff',
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff2@martinis.com'],
            [
                'name' => 'Tine',
                'phone' => '09170000003',
                'password' => $password,
                'role' => 'staff',
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff3@martinis.com'],
            [
                'name' => 'Kristine',
                'phone' => '09170000004',
                'password' => $password,
                'role' => 'staff',
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff4@martinis.com'],
            [
                'name' => 'Joy',
                'phone' => '09170000006',
                'password' => $password,
                'role' => 'staff',
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff5@martinis.com'],
            [
                'name' => 'Japhine',
                'phone' => '09170000007',
                'password' => $password,
                'role' => 'staff',
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff6@martinis.com'],
            [
                'name' => 'Karla',
                'phone' => '09170000008',
                'password' => $password,
                'role' => 'staff',
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff7@martinis.com'],
            [
                'name' => 'Joanna',
                'phone' => '09170000009',
                'password' => $password,
                'role' => 'staff',
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff8@martinis.com'],
            [
                'name' => 'Donna',
                'phone' => '09170000010',
                'password' => $password,
                'role' => 'staff',
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff9@martinis.com'],
            [
                'name' => 'Apple',
                'phone' => '09170000011',
                'password' => $password,
                'role' => 'staff',
            ]
        );

        User::updateOrCreate(
            ['email' => 'reception@martinis.com'],
            [
                'name' => 'Reception Desk',
                'phone' => '09170000005',
                'password' => $password,
                'role' => 'reception',
            ]
        );
    }
}
