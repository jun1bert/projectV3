<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('appointment_participant_service', 'rescheduled_to_appointment_id')) {
            Schema::table('appointment_participant_service', function (Blueprint $table) {
                $table->unsignedBigInteger('rescheduled_to_appointment_id')->nullable()->after('reschedule_count');
            });
        }

        Schema::table('appointment_participant_service', function (Blueprint $table) {
            $table->foreign('rescheduled_to_appointment_id', 'aps_rescheduled_appointment_fk')
                ->references('id')->on('appointments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('appointment_participant_service', function (Blueprint $table) {
            $table->dropForeign('aps_rescheduled_appointment_fk');
            $table->dropColumn('rescheduled_to_appointment_id');
        });
    }
};
