<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consent_forms', function (Blueprint $table) {
            $table->json('intake_details')->nullable()->after('email');
        });

        $terms = 'I voluntarily consent to receive facial and skincare treatments at Martinis & Manicures. I understand that results may vary and that no guarantees have been made regarding treatment outcomes. I confirm that I have disclosed all relevant medical information and agree to follow all aftercare instructions.';
        $templateId = DB::table('consent_templates')->where('name', 'Facial Treatment Consent Form')->value('id');
        if (! $templateId) {
            $templateId = DB::table('consent_templates')->insertGetId(['name' => 'Facial Treatment Consent Form', 'terms' => $terms, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('services')->where(function ($query) {
            $query->where('name', 'like', '%facial%')->orWhere('category', 'like', '%facial%');
        })->update(['requires_consent' => true, 'consent_template_id' => $templateId]);
    }

    public function down(): void
    {
        Schema::table('consent_forms', function (Blueprint $table) {
            $table->dropColumn('intake_details');
        });
    }
};
