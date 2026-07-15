<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ReceptionSeeder extends Seeder
{
    /**
     * Seed reception accounts only.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'reception@martinis.com'],
            [
                'name' => 'Reception',
                'phone' => '09170000010',
                'password' => Hash::make('password'),
                'role' => 'reception',
            ]
        );
    }
}
