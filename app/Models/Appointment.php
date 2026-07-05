<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Appointment extends Model
{
    protected $fillable = [
        'full_name',
        'contact_number',
        'email',
        'party_size',
        'client_id',
        'service_id',
        'service_package_id',
        'package_session_consumed',
        'price_at_booking',
        'date',
        'time',
        'notes',
        'status',
        'booking_type',
        'completion_notified_at',
    ];

    protected $casts = [
        'completion_notified_at' => 'datetime',
        'price_at_booking' => 'decimal:2',
        'package_session_consumed' => 'boolean',
        'party_size' => 'integer',
    ];

    public function assignedStaffMembers()
    {
        return $this->belongsToMany(User::class, 'appointment_staff')->withTimestamps();
    }

    public function serviceAssignments()
    {
        return $this->hasManyThrough(
            AppointmentServiceAssignment::class,
            AppointmentParticipant::class,
            'appointment_id',
            'appointment_participant_id'
        );
    }

    public function getFormattedTimeAttribute(): string
    {
        return Carbon::parse((string) $this->time)->format('g:i A');
    }

    public function getFriendlyDateAttribute(): string
    {
        $date = Carbon::parse((string) $this->date);

        return match (true) {
            $date->isToday() => 'Today, '.$date->format('F j, Y'),
            $date->isTomorrow() => 'Tomorrow, '.$date->format('F j, Y'),
            $date->isYesterday() => 'Yesterday, '.$date->format('F j, Y'),
            default => $date->format('l, F j, Y'),
        };
    }

    public function getFriendlyStatusAttribute(): string
    {
        return match ($this->status) {
            'in_progress' => 'In progress',
            'not_completed' => 'Not completed',
            'rescheduled' => 'Rescheduled',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    public function getFriendlyPaymentStatusAttribute(): string
    {
        return match ($this->payment_status) {
            'partially_paid' => 'Partially paid',
            'unpaid' => 'Not yet paid',
            default => ucfirst(str_replace('_', ' ', (string) $this->payment_status)),
        };
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function getAssignedStaffNamesAttribute(): string
    {
        $staff = $this->relationLoaded('serviceAssignments')
            ? $this->serviceAssignments->pluck('staff')->filter()->unique('id')
            : $this->serviceAssignments()->with('staff')->get()->pluck('staff')->filter()->unique('id');

        if ($staff->isEmpty()) {
            $staff = $this->relationLoaded('assignedStaffMembers')
                ? $this->assignedStaffMembers
                : $this->assignedStaffMembers()->get();
        }

        return $staff->pluck('name')->join(', ') ?: 'Unassigned';
    }

    public function getServiceAssignmentSummaryAttribute(): string
    {
        $participants = $this->relationLoaded('participants')
            ? $this->participants
            : $this->participants()->with(['services', 'serviceAssignments.staff'])->get();

        return $participants->flatMap(function ($participant) {
            return $participant->services->map(function ($service) use ($participant) {
                $names = $participant->serviceAssignments
                    ->where('service_id', $service->id)
                    ->pluck('staff.name')->filter()->join(', ');

                $status = ucfirst(str_replace('_', ' ', $service->pivot->status ?? 'scheduled'));
                $schedule = $service->pivot->scheduled_date
                    ? ' · '.$service->pivot->scheduled_date.' '.substr((string) $service->pivot->scheduled_time, 0, 5)
                    : '';

                return $participant->display_name.' — '.$service->name.': '.($names ?: 'Needs assignment').' · '.$status.$schedule;
            });
        })->join("\n");
    }

    public function getPaymentStatusAttribute(): string
    {
        return $this->billing_invoice?->status ?? 'unpaid';
    }

    /*
    |--------------------------------------------------------------------------
    | RELATION: SERVICE
    |--------------------------------------------------------------------------
    */
    public function service()
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function services()
    {
        return $this->belongsToMany(Service::class)
            ->withPivot('price_at_booking')
            ->withTimestamps()
            ->withTrashed();
    }

    public function participants()
    {
        return $this->hasMany(AppointmentParticipant::class)->orderBy('position');
    }

    public function getServiceNamesAttribute(): string
    {
        $services = $this->relationLoaded('services') ? $this->services : $this->services()->get();

        return $services->pluck('name')->join(', ') ?: ($this->service?->name ?? 'No service');
    }

    public function getServicesTotalAttribute(): float
    {
        $services = $this->relationLoaded('services') ? $this->services : $this->services()->get();

        if ($this->participants()->exists()) {
            $participants = $this->relationLoaded('participants') ? $this->participants : $this->participants()->with('services')->get();
            return (float) $participants->sum(fn ($participant) => $participant->total);
        }

        $perClient = $services->isNotEmpty()
            ? (float) $services->sum(fn ($service) => (float) $service->pivot->price_at_booking)
            : (float) ($this->price_at_booking ?? $this->service?->price ?? 0);

        return $perClient * max(1, (int) $this->party_size);
    }

    public function getPerClientTotalAttribute(): float
    {
        return $this->services_total / max(1, (int) $this->party_size);
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    public function servicePackage()
    {
        return $this->belongsTo(ServicePackage::class);
    }

    public function getBillingInvoiceAttribute(): ?Invoice
    {
        if ($this->invoice) {
            return $this->invoice;
        }

        if (! $this->service_package_id) {
            return null;
        }

        return Invoice::whereHas('appointment', fn ($query) => $query->where('service_package_id', $this->service_package_id))->first();
    }

    public function consentForm()
    {
        return $this->hasOne(ConsentForm::class);
    }

    public function consentForms()
    {
        return $this->hasMany(ConsentForm::class);
    }
}
