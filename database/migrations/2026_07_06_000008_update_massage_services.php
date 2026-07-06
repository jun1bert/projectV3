<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $services = [
            'Swedish Relaxation Massage' => [700, 900, 1200],
            'Traditional Filipino Hilot' => [800, 1000, 1200],
            'Therapeutic Recovery Massage' => [800, 1000, 1100],
            'Thai Stretch Massage' => [700, 900, 1100],
            'Shiatsu Pressure Therapy' => [800, 900, 1200],
            'Deep Tissue Release' => [800, 1000, 1200],
            'Lymphatic Drainage Massage' => [800, 1000, 1200],
            'Hawaiian Healing Massage' => [800, 1000, 1200],
            'Martinis Signature Massage' => [1000, 1300, 1500],
        ];
        $durations = [['1 Hour', 60, 0], ['1.5 Hours', 90, 1], ['2 Hours', 120, 2]];

        foreach ($services as $service => $prices) {
            foreach ($durations as [$durationLabel, $minutes, $priceIndex]) {
                $this->saveService("{$service} - {$durationLabel}", $prices[$priceIndex], $minutes);
            }
        }

        $this->saveService('Kids Massage - 1 Hour', 350, 60);
    }

    private function saveService(string $name, int $price, int $duration): void
    {
        DB::table('services')->updateOrInsert(
            ['name' => $name],
            [
                'category' => 'Massage Services',
                'price' => $price,
                'duration' => $duration,
                'session_count' => 1,
                'description' => null,
                'requires_consent' => false,
                'is_active' => true,
                'deleted_at' => null,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('services')->whereIn('name', [
            'Shiatsu Pressure Therapy - 1 Hour', 'Shiatsu Pressure Therapy - 1.5 Hours', 'Shiatsu Pressure Therapy - 2 Hours',
            'Deep Tissue Release - 1 Hour', 'Deep Tissue Release - 1.5 Hours', 'Deep Tissue Release - 2 Hours',
            'Lymphatic Drainage Massage - 1 Hour', 'Lymphatic Drainage Massage - 1.5 Hours', 'Lymphatic Drainage Massage - 2 Hours',
            'Hawaiian Healing Massage - 1 Hour', 'Hawaiian Healing Massage - 1.5 Hours', 'Hawaiian Healing Massage - 2 Hours',
        ])->delete();
    }
};
