<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_service_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('appointment_participant_id');
            $table->unsignedBigInteger('service_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
            $table->unique(
                ['appointment_participant_id', 'service_id', 'user_id'],
                'participant_service_staff_unique'
            );
            $table->index(['user_id', 'appointment_participant_id'], 'service_assign_staff_participant_idx');
            $table->foreign('appointment_participant_id', 'service_assign_participant_fk')
                ->references('id')->on('appointment_participants')->cascadeOnDelete();
            $table->foreign('service_id', 'service_assign_service_fk')
                ->references('id')->on('services')->restrictOnDelete();
            $table->foreign('user_id', 'service_assign_user_fk')
                ->references('id')->on('users')->restrictOnDelete();
        });

        // Existing appointment-wide assignments are copied to every booked
        // client/service line so no historical staff access or record is lost.
        DB::table('appointment_staff')
            ->join('appointment_participants', 'appointment_participants.appointment_id', '=', 'appointment_staff.appointment_id')
            ->join('appointment_participant_service', 'appointment_participant_service.appointment_participant_id', '=', 'appointment_participants.id')
            ->select(
                'appointment_participants.id as appointment_participant_id',
                'appointment_participant_service.service_id',
                'appointment_staff.user_id',
                'appointment_staff.created_at',
                'appointment_staff.updated_at'
            )
            ->orderBy('appointment_participants.id')
            ->each(function ($assignment) {
                DB::table('appointment_service_assignments')->insertOrIgnore([
                    'appointment_participant_id' => $assignment->appointment_participant_id,
                    'service_id' => $assignment->service_id,
                    'user_id' => $assignment->user_id,
                    'created_at' => $assignment->created_at ?? now(),
                    'updated_at' => $assignment->updated_at ?? now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_service_assignments');
    }
};
