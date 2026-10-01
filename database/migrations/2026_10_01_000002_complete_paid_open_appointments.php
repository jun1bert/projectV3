<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $appointmentIds = DB::table('appointments')
            ->join('invoices', 'invoices.appointment_id', '=', 'appointments.id')
            ->whereIn('appointments.status', ['confirmed', 'in_progress'])
            ->where('invoices.status', 'paid')
            ->pluck('appointments.id');

        if ($appointmentIds->isEmpty()) {
            return;
        }

        DB::table('appointment_participant_service')
            ->join('appointment_participants', 'appointment_participants.id', '=', 'appointment_participant_service.appointment_participant_id')
            ->whereIn('appointment_participants.appointment_id', $appointmentIds)
            ->whereIn('appointment_participant_service.status', ['scheduled', 'in_progress', 'not_completed'])
            ->update([
                'appointment_participant_service.status' => 'completed',
                'appointment_participant_service.completed_at' => now(),
                'appointment_participant_service.updated_at' => now(),
            ]);

        DB::table('appointments')
            ->whereIn('id', $appointmentIds)
            ->update([
                'status' => 'completed',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        //
    }
};
