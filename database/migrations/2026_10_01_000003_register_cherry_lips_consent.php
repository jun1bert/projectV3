<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $key = 'cherry-lips-rejuvenation-lip-booster';
        $form = config("consent-forms.{$key}");

        if (DB::table('consent_templates')->where('form_key', $key)->exists()) {
            return;
        }

        DB::table('consent_templates')->insert([
            'form_key' => $key,
            'name' => $form['name'],
            'terms' => $form['terms'],
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Preserve templates that may have been assigned or signed.
    }
};
