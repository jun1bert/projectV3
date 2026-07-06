<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $services = [
            'BIAB Overlay' => [500, 'Starting price. Final price may vary and will be confirmed at payment.'],
            'Hard Gel Overlay' => [550, 'Starting price. Final price may vary and will be confirmed at payment.'],
            'Soft Gel Extensions' => [800, 'Starting price. Final price may vary and will be confirmed at payment.'],
            'Removal Charges' => [150, 'Starts at PHP 150. Applicable to Gel Polish, Soft Gel Extensions, Hard Gel Extensions, BIAB Overlay, and Hard Gel Overlay. Removal of previous Martinis & Manicures work receives 50% off the removal fee.'],
        ];

        foreach ($services as $name => [$price, $description]) {
            DB::table('services')->where('name', $name)->update([
                'price' => $price,
                'description' => $description,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('services')->whereIn('name', array_keys([
            'BIAB Overlay' => true,
            'Hard Gel Overlay' => true,
            'Soft Gel Extensions' => true,
            'Removal Charges' => true,
        ]))->update(['description' => null, 'updated_at' => now()]);
    }
};
