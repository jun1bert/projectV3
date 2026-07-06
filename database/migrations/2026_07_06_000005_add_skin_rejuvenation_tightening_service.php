<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('services')->updateOrInsert(
            ['name' => 'Skin Rejuvenation and Tightening - Face'],
            [
                'category' => 'Skin Rejuvenation and Tightening',
                'price' => 1500,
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

    public function down(): void
    {
        DB::table('services')->where('name', 'Skin Rejuvenation and Tightening - Face')->delete();
    }
};
