<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $areas = [
            'Upper Lip' => [600, 3500, 4000],
            'Beard' => [800, 3800, 7000],
            'Underarm' => [950, 4500, 8000],
            'Half Arms' => [800, 5500, 6000],
            'Full Arms' => [1400, 6000, 12000],
            'Full Legs' => [2400, 9000, 18000],
            'Half Legs' => [1200, 4500, 9000],
            'Brazilian' => [1500, 7000, 13500],
        ];
        $packages = [['Single Session', 1, 0], ['5 Sessions', 5, 1], ['10 Sessions', 10, 2]];

        foreach ($areas as $area => $prices) {
            foreach ($packages as [$label, $sessions, $priceIndex]) {
                DB::table('services')->updateOrInsert(
                    ['name' => "Pico Diode Laser - {$area} - {$label}"],
                    [
                        'category' => 'Pico Diode Laser Hair Removal',
                        'price' => $prices[$priceIndex],
                        'duration' => null,
                        'session_count' => $sessions,
                        'description' => null,
                        'requires_consent' => true,
                        'is_active' => true,
                        'deleted_at' => null,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        DB::table('services')->where('category', 'Pico Diode Laser Hair Removal')->delete();
    }
};
