<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('services')->where('name', 'Foot Reflex Dagdagay')->update([
            'name' => 'Foot Reflex (Dagdagay)',
            'updated_at' => now(),
        ]);

        $prices = [
            'Back Massage' => 400,
            'Hands & Arm Relief' => 350,
            'Arms & Hand' => 350,
            'Feet & Legs' => 350,
            'Head Massage' => 300,
            'Foot Massage' => 300,
            'Foot Reflex (Dagdagay)' => 450,
        ];

        foreach ($prices as $name => $price) {
            DB::table('services')->where('name', $name)->update([
                'category' => 'Express Relief',
                'price' => $price,
                'duration' => 30,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('services')->where('category', 'Express Relief')->update([
            'duration' => null,
            'updated_at' => now(),
        ]);
        DB::table('services')->where('name', 'Foot Reflex (Dagdagay)')->update([
            'name' => 'Foot Reflex Dagdagay',
            'updated_at' => now(),
        ]);
    }
};
