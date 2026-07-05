<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppointmentServiceAssignment extends Model
{
    protected $fillable = ['appointment_participant_id', 'service_id', 'user_id'];

    public function participant()
    {
        return $this->belongsTo(AppointmentParticipant::class, 'appointment_participant_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }
}
