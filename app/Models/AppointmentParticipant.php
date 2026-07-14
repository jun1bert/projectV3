<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppointmentParticipant extends Model
{
    protected $fillable = ['appointment_id', 'client_id', 'name', 'position'];

    public function appointment() { return $this->belongsTo(Appointment::class); }
    public function client() { return $this->belongsTo(Client::class); }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'appointment_participant_service')
            ->withPivot('id', 'price_at_booking', 'status', 'scheduled_date', 'scheduled_time', 'reschedule_count', 'rescheduled_to_appointment_id', 'completed_at')
            ->withTimestamps()->withTrashed();
    }

    public function serviceLines()
    {
        return $this->hasMany(AppointmentParticipantService::class);
    }

    public function payments()
    {
        return $this->belongsToMany(InvoicePayment::class, 'invoice_payment_participant')
            ->withPivot('amount')->withTimestamps();
    }

    public function serviceAssignments()
    {
        return $this->hasMany(AppointmentServiceAssignment::class);
    }

    public function consentForms()
    {
        return $this->hasMany(ConsentForm::class);
    }

    public function getTotalAttribute(): float
    {
        $services = $this->relationLoaded('services') ? $this->services : $this->services()->get();
        return (float) $services
            ->reject(fn ($service) => ($service->pivot->status ?? 'scheduled') === 'rescheduled')
            ->sum(fn ($service) => (float) $service->pivot->price_at_booking);
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->name ?: 'Client '.$this->position;
    }
}
