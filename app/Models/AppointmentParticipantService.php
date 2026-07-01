<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppointmentParticipantService extends Model
{
    protected $table = 'appointment_participant_service';

    protected $fillable = [
        'appointment_participant_id', 'service_id', 'price_at_booking', 'status',
        'scheduled_date', 'scheduled_time', 'reschedule_count', 'rescheduled_to_appointment_id', 'completed_at',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
        'completed_at' => 'datetime',
        'reschedule_count' => 'integer',
    ];

    public function participant()
    {
        return $this->belongsTo(AppointmentParticipant::class, 'appointment_participant_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function rescheduledAppointment()
    {
        return $this->belongsTo(Appointment::class, 'rescheduled_to_appointment_id');
    }
}
