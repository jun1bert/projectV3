<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('services')
            ->where('category', 'Express Relief')
            ->update([
                'category' => 'Massage Services',
                'updated_at' => now(),
            ]);

        DB::table('services')
            ->where('category', 'Weight Loss Program')
            ->where('name', 'Weight Loss Program')
            ->update([
                'category' => 'Aesthetic Services',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('services')
            ->where('category', 'Massage Services')
            ->whereIn('name', [
                'Back Massage',
                'Hands & Arm Relief',
                'Arms & Hand',
                'Feet & Legs',
                'Head Massage',
                'Foot Massage',
                'Foot Reflex (Dagdagay)',
            ])
            ->update([
                'category' => 'Express Relief',
                'updated_at' => now(),
            ]);

        DB::table('services')
            ->where('category', 'Aesthetic Services')
            ->where('name', 'Weight Loss Program')
            ->update([
                'category' => 'Weight Loss Program',
                'updated_at' => now(),
            ]);
    }
};
