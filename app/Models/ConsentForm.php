<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsentForm extends Model
{
    protected $fillable = [
        'appointment_id',
        'appointment_participant_id',
        'service_id',
        'consent_template_id',
        'template_name',
        'full_name',
        'contact_number',
        'email',
        'intake_details',
        'consent_text',
        'signature_path',
        'signed_at',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
        'intake_details' => 'array',
    ];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function participant()
    {
        return $this->belongsTo(AppointmentParticipant::class, 'appointment_participant_id');
    }

    public function template()
    {
        return $this->belongsTo(ConsentTemplate::class, 'consent_template_id');
    }

}
