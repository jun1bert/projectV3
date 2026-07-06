<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $areas = [
            'Face' => [1500, 7000, 13500],
            'Under Arm' => [1000, 4500, 8500],
            'Elbows' => [1200, 5500, 10000],
            'Knees' => [1200, 5500, 10000],
            'Bikini Line' => [1800, 8500, 16000],
            'Neck' => [1500, 7000, 13500],
            'Buttocks' => [2200, 10500, 20000],
        ];
        $packages = [['Single Session', 1, 0], ['5 Sessions', 5, 1], ['10 Sessions', 10, 2]];

        foreach ($areas as $area => $prices) {
            foreach ($packages as [$label, $sessions, $priceIndex]) {
                DB::table('services')->updateOrInsert(
                    ['name' => "Hyperpigmentation and Whitening - {$area} - {$label}"],
                    [
                        'category' => 'Hyperpigmentation and Whitening',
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
        DB::table('services')->where('category', 'Hyperpigmentation and Whitening')->delete();
    }
};
