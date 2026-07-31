<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StaffSeeder extends Seeder
{
    /**
     * Seed staff accounts only.
     */
    public function run(): void
    {
        $staff = [
            [
                'name' => 'Marian',
                'email' => 'marian@martinis.com',
                'phone' => '09170000001',
            ],
            [
                'name' => 'Tine',
                'email' => 'tine@martinis.com',
                'phone' => '09170000002',
            ],
            [
                'name' => 'Kristine',
                'email' => 'kristine@martinis.com',
                'phone' => '09170000003',
            ],
            [
                'name' => 'Joy',
                'email' => 'joy@martinis.com',
                'phone' => '09170000004',
            ],
            [
                'name' => 'Japhine',
                'email' => 'japhine@martinis.com',
                'phone' => '09170000005',
            ],
            [
                'name' => 'Karla',
                'email' => 'karla@martinis.com',
                'phone' => '09170000006',
            ],
            [
                'name' => 'Joanna',
                'email' => 'joanna@martinis.com',
                'phone' => '09170000007',
            ],
            [
                'name' => 'Donna',
                'email' => 'donna@martinis.com',
                'phone' => '09170000008',
            ],
            [
                'name' => 'Apple',
                'email' => 'apple@martinis.com',
                'phone' => '09170000009',
            ],
            [
                'name' => 'Nyka',
                'email' => 'nyka@martinis.com',
                'phone' => '09170000013',
            ],
            [
                'name' => 'Marga',
                'email' => 'marga@martinis.com',
                'phone' => '09170000015',
            ]
        ];

        foreach ($staff as $member) {
            User::updateOrCreate(
                [
                    'name' => $member['name'],
                    'role' => 'staff',
                ],
                [
                    'email' => $member['email'],
                    'phone' => $member['phone'],
                    'password' => Hash::make('password'),
                ]
            );
        }
    }
}
