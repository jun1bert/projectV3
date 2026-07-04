<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consent_forms', function (Blueprint $table) {
            if (Schema::hasColumn('consent_forms', 'service_id')) {
                $table->dropUnique('appointment_participant_consent_unique');
                $table->unique(['appointment_id', 'appointment_participant_id', 'service_id'], 'appointment_participant_service_consent_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('consent_forms', function (Blueprint $table) {
            $table->dropUnique('appointment_participant_service_consent_unique');

            if (Schema::hasColumn('consent_forms', 'consent_template_id')) {
                $table->unique(['appointment_id', 'appointment_participant_id', 'consent_template_id'], 'appointment_participant_consent_unique');
            }
        });
    }
};
