<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $services = [
            'Face' => 850,
            'Underarms (UA)' => 500,
            'Groin Area' => 1000,
            'Buttocks' => 1500,
            'Neck & Nape' => 1500,
            'Arms' => 2000,
            'Legs' => 3000,
            'Full Body' => 6500,
        ];

        foreach ($services as $area => $price) {
            DB::table('services')->updateOrInsert(
                ['name' => "TCA Chemical Peel - {$area}"],
                [
                    'category' => 'TCA Chemical Peel',
                    'price' => $price,
                    'duration' => null,
                    'session_count' => 1,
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

    public function down(): void
    {
        DB::table('services')->where('category', 'TCA Chemical Peel')->delete();
    }
};
