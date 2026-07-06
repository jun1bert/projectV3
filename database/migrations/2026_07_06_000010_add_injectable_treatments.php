<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $services = [
            'Botox' => [180, 'Starts at PHP 180 per unit. Treatment areas include forehead lines, frown lines, crow\'s feet, Jawtox, Sweatox (underarms), bunny lines, Tinkerbell nose lift, gummy smile, lip lift, chin dimpling, platysmal bands, and Traptox. Units are customized based on individual needs and the treatment area. Final recommendations and pricing are provided during consultation.'],
            'Sclerotherapy - Per mL' => [2000, 'Vein refinement treatment. PHP 2,000 per mL. Final assessment, dosage, and treatment plan are provided during consultation.'],
            'Stretchmarks Reduction Treatment - Per 2.5 mL' => [4000, 'PHP 4,000 per 2.5 mL. Treatment areas include the abdomen, underarms, thighs, arms, tiger lines, inner thighs, and breast area. The amount used varies per client; final assessment and treatment plan are provided during consultation.'],
        ];

        foreach ($services as $name => [$price, $description]) {
            DB::table('services')->updateOrInsert(
                ['name' => $name],
                [
                    'category' => 'Aesthetic Services',
                    'price' => $price,
                    'duration' => null,
                    'session_count' => 1,
                    'description' => $description,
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
        DB::table('services')->whereIn('name', ['Sclerotherapy - Per mL', 'Stretchmarks Reduction Treatment - Per 2.5 mL'])->delete();
        DB::table('services')->where('name', 'Botox')->update(['description' => null, 'updated_at' => now()]);
    }
};
