<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('services')->where('name', 'Warts Removal')->update([
            'price' => 500,
            'description' => 'Starting price. Final price may vary and will be confirmed at payment.',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('services')->where('name', 'Warts Removal')->update([
            'description' => null,
            'updated_at' => now(),
        ]);
    }
};
