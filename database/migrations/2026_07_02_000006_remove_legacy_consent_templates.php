<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $legacyIds = DB::table('consent_templates')->whereNull('form_key')->pluck('id');

        DB::table('services')->whereIn('consent_template_id', $legacyIds)->update([
            'requires_consent' => false,
            'consent_template_id' => null,
        ]);

        $historicalIds = DB::table('consent_forms')
            ->whereIn('consent_template_id', $legacyIds)
            ->pluck('consent_template_id');

        DB::table('consent_templates')
            ->whereIn('id', $legacyIds->diff($historicalIds))
            ->delete();

        // Rows referenced by signed records remain only as immutable historical metadata.
        DB::table('consent_templates')->whereIn('id', $historicalIds)->update(['is_active' => false]);
    }

    public function down(): void {}
};
