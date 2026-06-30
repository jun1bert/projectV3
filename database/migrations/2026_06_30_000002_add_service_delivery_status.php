<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_participant_service', function (Blueprint $table) {
            $table->string('status', 24)->default('scheduled')->after('price_at_booking');
            $table->date('scheduled_date')->nullable()->after('status');
            $table->time('scheduled_time')->nullable()->after('scheduled_date');
            $table->unsignedSmallInteger('reschedule_count')->default(0)->after('scheduled_time');
            $table->timestamp('completed_at')->nullable()->after('reschedule_count');
            $table->index('status', 'participant_service_status_idx');
        });

        Schema::create('appointment_service_status_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('appointment_participant_service_id');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_status', 24);
            $table->string('to_status', 24);
            $table->date('scheduled_date')->nullable();
            $table->time('scheduled_time')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreign('appointment_participant_service_id', 'service_status_log_line_fk')
                ->references('id')->on('appointment_participant_service')->cascadeOnDelete();
        });

        $completedAppointmentIds = DB::table('appointments')->where('status', 'completed')->pluck('id');
        if ($completedAppointmentIds->isNotEmpty()) {
            DB::table('appointment_participant_service')
                ->whereIn('appointment_participant_id', DB::table('appointment_participants')
                    ->select('id')->whereIn('appointment_id', $completedAppointmentIds))
                ->update(['status' => 'completed', 'completed_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_service_status_logs');
        Schema::table('appointment_participant_service', function (Blueprint $table) {
            $table->dropIndex('participant_service_status_idx');
            $table->dropColumn(['status', 'scheduled_date', 'scheduled_time', 'reschedule_count', 'completed_at']);
        });
    }
};
