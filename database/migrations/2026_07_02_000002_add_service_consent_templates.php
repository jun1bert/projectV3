<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('consent_templates')) Schema::create('consent_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('terms');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        if (! Schema::hasColumn('services', 'consent_template_id')) Schema::table('services', function (Blueprint $table) {
            $table->foreignId('consent_template_id')->nullable()->after('requires_consent')
                ->constrained()->nullOnDelete();
        });

        if (! Schema::hasColumn('consent_forms', 'appointment_participant_id')) Schema::table('consent_forms', function (Blueprint $table) {
            $table->dropForeign(['appointment_id']);
            $table->dropUnique('consent_forms_appointment_id_unique');
            $table->foreignId('appointment_participant_id')->nullable()->after('appointment_id')
                ->constrained('appointment_participants')->restrictOnDelete();
            $table->foreignId('consent_template_id')->nullable()->after('service_id')
                ->constrained()->restrictOnDelete();
            $table->string('template_name')->nullable()->after('consent_template_id');
            $table->index('appointment_id');
            $table->foreign('appointment_id')->references('id')->on('appointments')->cascadeOnDelete();
            $table->unique(
                ['appointment_id', 'appointment_participant_id', 'consent_template_id'],
                'appointment_participant_consent_unique'
            );
        });

        $terms = implode("\n", [
            'I voluntarily request the selected service.',
            'I have disclosed relevant allergies, health conditions, medications, pregnancy, or skin and nail concerns.',
            'I understand the service has been explained to me and I may ask questions or stop the service at any time.',
            'I agree to follow the aftercare guidance provided by Martinis and Manicures.',
            'I have read and agree to these statements.',
        ]);
        $templateId = DB::table('consent_templates')->where('name', 'General Treatment Consent')->value('id');
        if (! $templateId) {
            $templateId = DB::table('consent_templates')->insertGetId([
                'name' => 'General Treatment Consent',
                'terms' => $terms,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        DB::table('services')->where('requires_consent', true)->update(['consent_template_id' => $templateId]);
    }

    public function down(): void
    {
        Schema::table('consent_forms', function (Blueprint $table) {
            $table->dropUnique('appointment_participant_consent_unique');
            $table->dropForeign(['appointment_participant_id']);
            $table->dropForeign(['consent_template_id']);
            $table->dropColumn(['appointment_participant_id', 'consent_template_id', 'template_name']);
            $table->unique('appointment_id');
        });
        Schema::table('services', function (Blueprint $table) {
            $table->dropConstrainedForeignId('consent_template_id');
        });
        Schema::dropIfExists('consent_templates');
    }
};
