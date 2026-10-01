<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentServiceAssignment;
use App\Models\AppointmentParticipantService;
use App\Models\Client;
use App\Models\ConsentForm;
use App\Models\ConsentTemplate;
use App\Models\AppointmentParticipant;
use App\Models\MembershipPlan;
use App\Models\Service;
use App\Models\ServicePackage;
use App\Support\ServicePricing;
use App\Models\User;
use App\Services\AppointmentCompletionNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    private const DAILY_CONFIRMED_LIMIT = 10;

    /*
    |--------------------------------------------------------------------------
    | ONLINE BOOKING (CUSTOMER)
    |--------------------------------------------------------------------------
    */
    public function store(Request $request)
    {
        $participantServiceIds = collect($request->input('participants', []))->pluck('service_ids')->flatten()->filter()->unique()->values()->all();
        $request->merge([
            'contact_number' => preg_replace('/\s+/', '', (string) $request->input('contact_number')),
            'service_ids' => $request->input('service_ids', $participantServiceIds ?: ($request->filled('service_id') ? [$request->input('service_id')] : [])),
            'party_size' => count($request->input('participants', [])) ?: $request->input('party_size', 1),
        ]);

        if ($request->filled('service_id') && ! Service::whereKey($request->input('service_id'))->where('is_active', true)->exists()) {
            return back()->withInput()->withErrors(['service_id' => 'The selected service is not available.']);
        }

        $validated = $request->validate([
            'full_name' => 'required|string|min:2|max:255',
            'contact_number' => ['required', 'string', 'max:20', 'regex:/^(\+63|0)9\d{9}$/'],
            'email' => 'nullable|email|max:255',
            'party_size' => 'required|integer|min:1|max:10',
            'service_ids' => 'required|array|min:1',
            'service_ids.*' => ['integer', 'distinct', Rule::exists('services', 'id')->where('is_active', true)],
            'participants' => 'nullable|array|min:1|max:10',
            'participants.*.name' => 'required_with:participants|string|min:2|max:255',
            'participants.*.service_ids' => 'required_with:participants|array|min:1',
            'participants.*.service_ids.*' => ['integer', Rule::exists('services', 'id')->where('is_active', true)],
            'date' => 'required|date|after_or_equal:today',
            'time' => ['required', 'date_format:H:i', Rule::in($this->appointmentTimeSlots())],
            'notes' => 'nullable|string|max:1000',
            'consent_accepted' => 'nullable|boolean',
            'consent_signature' => 'nullable|string|max:3000000',
        ], [
            'contact_number.regex' => 'Please enter a valid PH mobile number, for example 09171234567.',
            'date.after_or_equal' => 'Please choose today or a future date.',
        ]);

        $services = Service::with('consentTemplate')->whereIn('id', $validated['service_ids'])->get();
        $service = $services->first();
        if ($services->contains(fn ($item) => (int) $item->session_count > 1)
            && $validated['party_size'] > 1) {
            return back()->withInput()->withErrors([
                'service_ids' => 'A multi-session package can only be booked for one client.',
            ]);
        }
        if ($this->confirmedCountForDate($validated['date']) + $validated['party_size'] > self::DAILY_CONFIRMED_LIMIT) {
            return back()
                ->withInput()
                ->withErrors([
                    'date' => 'We are fully booked for that date. Please try again tomorrow, choose another date, or try walk-in.',
                ]);
        }

        DB::transaction(function () use ($validated, $service, $services) {
            $client = $this->resolveClient($validated);
            $appointment = Appointment::create([
                'full_name' => $validated['full_name'],
                'contact_number' => $validated['contact_number'],
                'email' => $validated['email'] ?? null,
                'party_size' => $validated['party_size'],
                'client_id' => $client->id,
                'service_id' => $service->id,
                'price_at_booking' => $this->participantBookingTotal($validated, $services),
                'date' => $validated['date'],
                'time' => $validated['time'],
                'notes' => $validated['notes'] ?? null,
                'status' => 'pending',
            ]);

            $this->syncAppointmentServices($appointment, $services);
            $this->syncAppointmentParticipants($appointment, $validated, $services);

            $this->attachServicePackage($appointment, $services->first(fn ($item) => (int) $item->session_count > 1) ?? $service, $client);

        });

        $destination = Auth::check() && Auth::user()->role === 'customer'
            ? route('customer.bookings.index')
            : route('welcome', ['booking' => 'success']) . '#book';

        return redirect($destination)->with('success', 'Appointment submitted successfully!');
    }

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD
    |--------------------------------------------------------------------------
    */
    public function dashboard()
    {
        $user = Auth::user();
        if ($user->role === 'customer') {
            return app(CustomerBookingController::class)->index();
        }

        $this->completePaidOpenAppointments();

        $calendarFrom = now()->startOfMonth()->startOfWeek(\Carbon\Carbon::SUNDAY)->toDateString();
        $calendarTo = now()->endOfMonth()->endOfWeek(\Carbon\Carbon::SATURDAY)->toDateString();
        $query = Appointment::query()->whereBetween('date', [$calendarFrom, $calendarTo]);

        if (in_array($user->role, ['admin', 'management', 'reception'])) {
            $appointments = $query->latest()->get();
        } elseif ($user->role === 'staff') {
            $appointments = $query
                ->with(['participants.services', 'participants.serviceAssignments.staff', 'services'])
                ->where(function ($assigned) use ($user) {
                    $assigned->whereHas('assignedStaffMembers', fn ($staff) => $staff->where('users.id', $user->id))
                        ->orWhereHas('participants.serviceAssignments', fn ($assignments) => $assignments->where('user_id', $user->id));
                })
                ->latest()
                ->get();
            return view('staff.dashboard', compact('appointments'));
        } else {
            $appointments = $query
                ->whereHas('client', fn ($client) => $client->where('user_id', $user->id))
                ->latest()
                ->get();
        }

        return view('dashboard', compact('appointments'));
    }

    private function completePaidOpenAppointments(): void
    {
        $appointments = Appointment::query()
            ->whereIn('status', ['confirmed', 'in_progress'])
            ->whereHas('invoice', fn ($invoice) => $invoice->where('status', 'paid'))
            ->get();

        foreach ($appointments as $appointment) {
            AppointmentParticipantService::whereHas(
                'participant',
                fn ($query) => $query->where('appointment_id', $appointment->id)
            )
                ->whereIn('status', ['scheduled', 'in_progress', 'not_completed'])
                ->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                    'updated_at' => now(),
                ]);

            $appointment->forceFill(['status' => 'completed'])->save();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    */
    public function index(Request $request)
    {
        if (! in_array(Auth::user()->role, ['admin', 'management', 'staff', 'reception'])) {
            abort(403);
        }

        $workflow = $request->string('workflow')->value() ?: 'today';
        $search = trim($request->string('search')->value());
        $status = $request->string('status')->value();
        $payment = $request->string('payment')->value();
        $staffId = $request->integer('staff_id');
        $dateFrom = $request->string('date_from')->value();
        $dateTo = $request->string('date_to')->value();

        $baseQuery = Appointment::query()
            ->when(Auth::user()->role === 'staff', function ($query) {
                $query->where(function ($assigned) {
                    $assigned->whereHas('assignedStaffMembers', fn ($staff) => $staff->where('users.id', Auth::id()))
                        ->orWhereHas('participants.serviceAssignments', fn ($assignments) => $assignments->where('user_id', Auth::id()));
                });
            });

        $workflowCounts = [
            'today' => (clone $baseQuery)->whereDate('date', today())->where('status', '!=', 'cancelled')->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'confirmed' => (clone $baseQuery)->whereIn('status', ['confirmed', 'in_progress'])->count(),
            'attention' => (clone $baseQuery)->whereNotIn('status', ['cancelled', 'completed'])->where(function ($query) {
                $query->whereDoesntHave('serviceAssignments')
                    ->orWhere(function ($consent) {
                        $consent->whereHas('services', fn ($services) => $services->where('requires_consent', true))
                            ->whereDoesntHave('consentForm');
                    });
            })->count(),
            'completed' => (clone $baseQuery)->where('status', 'completed')->count(),
            'all' => (clone $baseQuery)->count(),
        ];

        $appointments = $baseQuery
            ->with(['client.activeMembership.plan', 'service', 'services.consentTemplate', 'participants.client.activeMembership.plan', 'participants.services.consentTemplate', 'participants.serviceAssignments.staff', 'participants.payments', 'serviceAssignments.staff', 'servicePackage.appointments', 'assignedStaffMembers', 'invoice.payments', 'consentForm', 'consentForms.participant', 'consentForms.template'])
            ->when($workflow === 'today', fn ($query) => $query->whereDate('date', today())->where('status', '!=', 'cancelled'))
            ->when($workflow === 'pending', fn ($query) => $query->where('status', 'pending'))
            ->when($workflow === 'confirmed', fn ($query) => $query->whereIn('status', ['confirmed', 'in_progress']))
            ->when($workflow === 'completed', fn ($query) => $query->where('status', 'completed'))
            ->when($workflow === 'attention', fn ($query) => $query->whereNotIn('status', ['cancelled', 'completed'])->where(function ($attention) {
                $attention->whereDoesntHave('serviceAssignments')
                    ->orWhere(function ($consent) {
                        $consent->whereHas('services', fn ($services) => $services->where('requires_consent', true))
                            ->whereDoesntHave('consentForm');
                    });
            }))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($match) use ($search) {
                    $match->where('full_name', 'like', "%{$search}%")
                        ->orWhere('contact_number', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('services', fn ($services) => $services->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($staffId, fn ($query) => $query->whereHas('assignedStaffMembers', fn ($staff) => $staff->where('users.id', $staffId)))
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('date', '<=', $dateTo))
            ->when($payment === 'paid', fn ($query) => $query->whereHas('invoice', fn ($invoice) => $invoice->where('status', 'paid')))
            ->when($payment === 'unpaid', fn ($query) => $query->where(function ($unpaid) {
                $unpaid->whereDoesntHave('invoice')->orWhereHas('invoice', fn ($invoice) => $invoice->where('status', '!=', 'paid'));
            }))
            ->orderByRaw("CASE status WHEN 'in_progress' THEN 0 WHEN 'pending' THEN 1 WHEN 'confirmed' THEN 1 WHEN 'completed' THEN 2 WHEN 'cancelled' THEN 4 ELSE 3 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();
        $staff = User::where('role', 'staff')->orderBy('name')->get();
        $services = Service::all();
        $consentRecords = $appointments->getCollection()
            ->filter(fn ($appointment) => $appointment->consentForms->isNotEmpty())
            ->mapWithKeys(fn ($appointment) => [
                $appointment->id => $appointment->consentForms->map(fn ($consent) => [
                    'id' => $consent->id,
                    'name' => $consent->full_name,
                    'participant' => $consent->participant?->display_name ?? $consent->full_name,
                    'contact' => $consent->contact_number,
                    'email' => $consent->email,
                    'service' => $consent->template_name ?? $consent->service?->name ?? 'Service',
                    'signed_at' => optional($consent->signed_at)->format('M d, Y h:i A'),
                    'consent_text' => $consent->consent_text,
                    'form_key' => $consent->template?->form_key,
                    'intake_details' => $consent->intake_details,
                    'signature_url' => route('consents.signature', $consent),
                ])->values(),
            ]);
        $appointmentRecords = $appointments->getCollection()->mapWithKeys(function ($appointment) {
            $requirements = $this->consentRequirements($appointment);
            return [
            $appointment->id => [
                'id' => $appointment->id,
                'full_name' => $appointment->full_name,
                'contact_number' => $appointment->contact_number,
                'email' => $appointment->email,
                'photo_url' => $appointment->client?->photo_url,
                'party_size' => $appointment->party_size,
                'membership' => $appointment->client?->activeMembership ? [
                    'name' => $appointment->client->activeMembership->plan->name,
                    'discount_type' => $appointment->client->activeMembership->plan->discount_type,
                    'discount_value' => (float) $appointment->client->activeMembership->plan->discount_value,
                    'starts_at' => $appointment->client->activeMembership->starts_at->toDateString(),
                    'expires_at' => $appointment->client->activeMembership->expires_at->toDateString(),
                ] : null,
                'per_client_total' => $appointment->per_client_total,
                'clients_paid' => (int) ($appointment->billing_invoice?->payments
                    ?->where('payment_scope', 'per_client')->sum('client_count') ?? 0),
                'participants' => $appointment->participants->map(fn ($participant) => [
                    'id' => $participant->id,
                    'client_id' => $participant->client_id,
                    'position' => $participant->position,
                    'name' => $participant->display_name,
                    'services' => $participant->services->pluck('name')->join(', '),
                    'service_items' => $participant->services->map(function ($service) use ($participant) {
                        $assignments = $participant->serviceAssignments->where('service_id', $service->id);

                        return [
                            'id' => $service->id,
                            'participant_id' => $participant->id,
                            'line_id' => $service->pivot->id,
                            'name' => $service->name,
                            'status' => $service->pivot->status ?? 'scheduled',
                            'scheduled_date' => $service->pivot->scheduled_date,
                            'scheduled_time' => $service->pivot->scheduled_time ? substr((string) $service->pivot->scheduled_time, 0, 5) : null,
                            'reschedule_count' => (int) ($service->pivot->reschedule_count ?? 0),
                            'rescheduled_to_appointment_id' => $service->pivot->rescheduled_to_appointment_id,
                            'staff_ids' => $assignments->pluck('user_id')->values(),
                            'staff_names' => $assignments->pluck('staff.name')->filter()->values(),
                        ];
                    })->values(),
                    'total' => $participant->total,
                    'paid' => (float) $participant->payments->sum(fn ($payment) => (float) $payment->pivot->amount),
                    'membership' => $participant->client?->activeMembership ? [
                        'id' => $participant->client->activeMembership->id,
                        'name' => $participant->client->activeMembership->plan->name,
                        'discount_type' => $participant->client->activeMembership->plan->discount_type,
                        'discount_value' => (float) $participant->client->activeMembership->plan->discount_value,
                    ] : null,
                ])->values(),
                'service_id' => $appointment->service_id,
                'service_ids' => $appointment->services->pluck('id')->values(),
                'service_name' => $appointment->service_names,
                'service_price' => $appointment->services_total,
                'date' => $appointment->date,
                'time' => substr((string) $appointment->time, 0, 5),
                'display_time' => $appointment->formatted_time,
                'notes' => $appointment->notes,
                'status' => $appointment->status,
                'booking_type' => $appointment->booking_type ?? 'online',
                'assigned_staff_ids' => $appointment->assignedStaffMembers->pluck('id')->values(),
                'assigned_staff' => $appointment->assigned_staff_names,
                'payment_status' => $appointment->payment_status ?? 'unpaid',
                'has_invoice' => (bool) $appointment->billing_invoice || (bool) $appointment->service_package_id,
                'services_locked' => (bool) $appointment->service_package_id || ((bool) $appointment->billing_invoice && $appointment->status !== 'completed'),
                'billing_invoice_id' => $appointment->billing_invoice?->id,
                'billing_service_total' => (float) ($appointment->billing_invoice?->service_total
                    ?? $appointment->servicePackage?->total_price
                    ?? $appointment->price_at_booking
                    ?? 0),
                'billing_add_on_total' => (float) max(0,
                    (float) ($appointment->billing_invoice?->grand_total ?? 0)
                    - (float) ($appointment->billing_invoice?->service_total ?? 0)
                ),
                'billing_total' => (float) ($appointment->billing_invoice?->grand_total
                    ?? $appointment->servicePackage?->total_price
                    ?? $appointment->price_at_booking
                    ?? 0),
                'billing_paid' => (float) ($appointment->billing_invoice?->amount_paid ?? 0),
                'billing_balance' => (float) ($appointment->billing_invoice?->balance
                    ?? $appointment->servicePackage?->total_price
                    ?? $appointment->price_at_booking
                    ?? 0),
                'pricing_services' => $appointment->participants->flatMap(fn ($participant) => $participant->services)
                    ->filter(fn ($service) => ServicePricing::isVariable($service->name))
                    ->groupBy('id')->map(function ($lines) {
                        $service = $lines->first();
                        return [
                            'id' => $service->id,
                            'name' => $service->name,
                            'unit_price' => (float) $service->pivot->price_at_booking,
                            'count' => $lines->count(),
                            'pricing_mode' => ServicePricing::usesQuantity($service->name) ? 'quantity' : 'manual',
                            'quantity_unit' => ServicePricing::quantityUnit($service->name),
                        ];
                    })->values(),
                'package' => $appointment->servicePackage ? [
                    'id' => $appointment->servicePackage->id,
                    'total_sessions' => $appointment->servicePackage->total_sessions,
                    'used_sessions' => $appointment->servicePackage->used_sessions,
                    'remaining_sessions' => $appointment->servicePackage->remaining_sessions,
                    'available_sessions' => $appointment->servicePackage->available_sessions,
                    'status' => $appointment->servicePackage->status,
                    'can_schedule_next' => $appointment->servicePackage->status === 'active'
                        && $appointment->servicePackage->available_sessions > 0
                        && ! $appointment->servicePackage->appointments->contains(fn ($session) => ! in_array($session->status, ['completed', 'cancelled', 'rescheduled'], true)),
                    'sessions' => $appointment->servicePackage->appointments->sortBy(fn ($session) => $session->date.' '.$session->time)->map(fn ($session) => [
                        'id' => $session->id,
                        'date' => $session->date,
                        'time' => $session->formatted_time,
                        'status' => $session->status,
                        'consumed' => (bool) $session->package_session_consumed,
                    ])->values(),
                ] : null,
                'requires_consent' => $appointment->services->contains('requires_consent', true),
                'has_consent' => $requirements->isEmpty() || $requirements->every(fn ($requirement) => $requirement['signed']),
                'consent_requirements' => $requirements->values(),
            ],
        ];
        });

        $membershipPlans = MembershipPlan::where('is_active', true)->orderBy('name')->get();
        $membershipPlanRecords = $membershipPlans->map(fn ($plan) => [
            'id' => $plan->id,
            'name' => $plan->name,
            'price' => (float) $plan->price,
            'discount_type' => $plan->discount_type,
            'discount_value' => (float) $plan->discount_value,
        ])->values();

        return response()
            ->view('appointments.index', compact('appointments', 'staff', 'services', 'consentRecords', 'appointmentRecords', 'workflow', 'workflowCounts', 'membershipPlans', 'membershipPlanRecords'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function scheduleNextPackageSession(Request $request, ServicePackage $package)
    {
        abort_unless(in_array(Auth::user()->role, ['admin', 'management', 'reception'], true), 403);

        $validated = $request->validate([
            'date' => 'required|date|after_or_equal:today',
            'time' => ['required', 'date_format:H:i', Rule::in($this->appointmentTimeSlots())],
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $appointment = DB::transaction(function () use ($package, $validated) {
                $package = ServicePackage::query()
                    ->with(['client', 'service'])
                    ->lockForUpdate()
                    ->findOrFail($package->id);

                if ($package->status !== 'active' || $package->available_sessions < 1) {
                    throw new \RuntimeException('PACKAGE_SESSIONS_EXHAUSTED');
                }

                if ($package->appointments()
                    ->whereNotIn('status', ['completed', 'cancelled', 'rescheduled'])
                    ->exists()) {
                    throw new \RuntimeException('PACKAGE_SESSION_STILL_ACTIVE');
                }

                if ($package->appointments()
                    ->whereDate('date', $validated['date'])
                    ->where('status', '!=', 'cancelled')
                    ->exists()) {
                    throw new \RuntimeException('PACKAGE_DATE_ALREADY_BOOKED');
                }

                if ($this->confirmedCountForDate($validated['date']) + 1 > self::DAILY_CONFIRMED_LIMIT) {
                    throw new \RuntimeException('DAILY_CONFIRMED_LIMIT_REACHED');
                }

                $appointment = Appointment::create([
                    'full_name' => $package->client->full_name,
                    'contact_number' => $package->client->contact_number,
                    'email' => $package->client->email,
                    'party_size' => 1,
                    'client_id' => $package->client_id,
                    'service_id' => $package->service_id,
                    'service_package_id' => $package->id,
                    'price_at_booking' => 0,
                    'date' => $validated['date'],
                    'time' => $validated['time'],
                    'notes' => $validated['notes'] ?? null,
                    'status' => 'confirmed',
                    'booking_type' => 'online',
                ]);

                $appointment->services()->sync([
                    $package->service_id => ['price_at_booking' => 0],
                ]);
                $participant = $appointment->participants()->create([
                    'client_id' => $package->client_id,
                    'name' => $package->client->full_name,
                    'position' => 1,
                ]);
                $participant->services()->sync([
                    $package->service_id => ['price_at_booking' => 0],
                ]);

                return $appointment;
            });

            return response()->json([
                'success' => true,
                'message' => 'Next package session scheduled successfully.',
                'appointment_id' => $appointment->id,
            ]);
        } catch (\RuntimeException $exception) {
            $message = match ($exception->getMessage()) {
                'PACKAGE_SESSIONS_EXHAUSTED' => 'This package has no sessions available to schedule.',
                'PACKAGE_SESSION_STILL_ACTIVE' => 'Complete or cancel the current package session before scheduling the next one.',
                'PACKAGE_DATE_ALREADY_BOOKED' => 'This package already has a session scheduled on that date.',
                'DAILY_CONFIRMED_LIMIT_REACHED' => 'That date is already at the confirmed booking limit.',
                default => 'Unable to schedule the next package session.',
            };

            return response()->json(['success' => false, 'message' => $message], 422);
        }
    }

    public function update(Request $request, $id)
    {
        if (! in_array(Auth::user()->role, ['admin', 'management', 'reception'])) {
            abort(403);
        }

        $request->merge([
            'contact_number' => preg_replace('/\s+/', '', (string) $request->input('contact_number')),
            'service_ids' => $request->input('service_ids', $request->filled('service_id') ? [$request->input('service_id')] : []),
            'party_size' => $request->input('party_size', 1),
        ]);

        $validated = $request->validate([
            'full_name' => 'required|string|min:2|max:255',
            'contact_number' => ['required', 'string', 'max:20', 'regex:/^(\+63|0)9\d{9}$/'],
            'email' => 'nullable|email|max:255',
            'party_size' => 'required|integer|min:1|max:10',
            'service_ids' => 'required|array|min:1',
            'service_ids.*' => 'integer|distinct|exists:services,id',
            'participants' => 'nullable|array|min:1|max:10',
            'participants.*.name' => 'required_with:participants|string|min:2|max:255',
            'participants.*.service_ids' => 'required_with:participants|array|min:1',
            'participants.*.service_ids.*' => 'integer|exists:services,id',
            'date' => 'required|date',
            'time' => ['required', 'date_format:H:i', Rule::in($this->appointmentTimeSlots())],
            'notes' => 'nullable|string|max:1000',
            'status' => 'required|in:pending,confirmed,in_progress,cancelled,completed,rescheduled',
            'service_assignments' => 'nullable|array',
            'service_assignments.*' => 'array',
            'service_assignments.*.*' => 'array',
            'service_assignments.*.*.*' => 'integer|exists:users,id',
            'assigned_staff_ids' => 'nullable|array',
            'assigned_staff_ids.*' => 'integer|distinct|exists:users,id',
        ], [
            'contact_number.regex' => 'Please enter a valid PH mobile number, for example 09171234567.',
        ]);

        $assignmentStaffIds = collect($validated['service_assignments'] ?? [])
            ->flatten()
            ->merge($validated['assigned_staff_ids'] ?? [])
            ->unique()->values()->all();
        if (! $this->areStaffMembers($assignmentStaffIds)) {
            return response()->json(['success' => false, 'message' => 'Selected user is not a staff member.'], 422);
        }

        try {
            $completedAppointment = DB::transaction(function () use ($id, $validated) {
                $appointment = Appointment::with(['invoice', 'services.consentTemplate', 'participants.services.consentTemplate', 'consentForms'])->findOrFail($id);
                $oldStatus = $appointment->status;
                $serviceIds = collect($validated['service_ids'])->map(fn ($id) => (int) $id)->sort()->values();
                $oldServiceIds = $appointment->services->pluck('id')->map(fn ($id) => (int) $id)->sort()->values();
                $structureChanged = $oldServiceIds->all() !== $serviceIds->all()
                    || (int) $appointment->party_size !== (int) $validated['party_size'];
                if ($validated['status'] === 'completed' && ! $this->allRequiredConsentsSigned($appointment)) {
                    throw new \RuntimeException('CONSENT_REQUIRED');
                }
                if ($validated['status'] === 'completed' && AppointmentParticipantService::whereHas(
                    'participant', fn ($query) => $query->where('appointment_id', $appointment->id)
                )->where('status', '!=', 'completed')->exists()) {
                    throw new \RuntimeException('UNFINISHED_SERVICES');
                }

                if ($appointment->billing_invoice && ! in_array($appointment->status, ['completed'], true) && $oldServiceIds->all() !== $serviceIds->all()) {
                    throw new \RuntimeException('PAID_SERVICE_CHANGE_BLOCKED');
                }

                if ($appointment->service_package_id && ($serviceIds->count() !== 1 || $validated['party_size'] > 1 || (int) $appointment->service_id !== $serviceIds->first())) {
                    throw new \RuntimeException('PACKAGE_SERVICE_CHANGE_BLOCKED');
                }

                if (
                    $validated['status'] === 'confirmed' &&
                    $appointment->status !== 'confirmed' &&
                    $this->confirmedCountForDate($validated['date'], $appointment->id) + $validated['party_size'] > self::DAILY_CONFIRMED_LIMIT
                ) {
                    throw new \RuntimeException('DAILY_CONFIRMED_LIMIT_REACHED');
                }

                $services = Service::whereIn('id', $serviceIds)->get();
                $appointment->fill([
                    'full_name' => $validated['full_name'],
                    'contact_number' => $validated['contact_number'],
                    'email' => $validated['email'] ?? null,
                    'party_size' => $validated['party_size'],
                    'service_id' => $serviceIds->first(),
                    'date' => $validated['date'],
                    'time' => $validated['time'],
                    'notes' => $validated['notes'] ?? null,
                    'status' => $validated['status'],
                ]);

                $appointment->price_at_booking = $this->participantBookingTotal($validated, $services);

                $appointment->client_id = $this->resolveClient($validated)->id;

                $appointment->save();
                $this->syncAppointmentServices($appointment, $services);
                if ($appointment->billing_invoice) {
                    if ((int) $appointment->party_size !== (int) $validated['party_size']) {
                        throw new \RuntimeException('PAID_PARTY_CHANGE_BLOCKED');
                    }
                    $this->appendMissingParticipantServices($appointment, $validated, $services);
                } elseif ((int) $appointment->party_size !== (int) $validated['party_size']) {
                    $this->syncAppointmentParticipants($appointment, $validated, $services);
                } else {
                    $this->appendMissingParticipantServices($appointment, $validated, $services);
                }
                $this->refreshAppointmentBilling($appointment);
                $this->syncPackageConsumption($appointment, $oldStatus);
                $this->syncServiceAssignments(
                    $appointment,
                    $validated['status'] === 'cancelled' ? [] : ($validated['service_assignments'] ?? []),
                    $validated['status'] !== 'cancelled' && ! array_key_exists('service_assignments', $validated)
                        ? ($validated['assigned_staff_ids'] ?? [])
                        : null
                );

                return $oldStatus !== 'completed' && $appointment->status === 'completed'
                    ? $appointment->fresh(['service', 'services'])
                    : null;
            });

            if ($completedAppointment) {
                app(AppointmentCompletionNotifier::class)->notify($completedAppointment);
            }

            return response()->json([
                'success' => true,
                'message' => 'Appointment updated successfully.',
            ]);
        } catch (\RuntimeException $e) {
            $messages = [
                'DAILY_CONFIRMED_LIMIT_REACHED' => 'This date already has 10 confirmed clients.',
                'PAID_SERVICE_CHANGE_BLOCKED' => 'This appointment already has an invoice. Services can only be changed after it is completed.',
                'PAID_PARTY_CHANGE_BLOCKED' => 'Client count cannot be changed after payment. Add the forgotten service to the existing client instead.',
                'PACKAGE_SERVICE_CHANGE_BLOCKED' => 'The service cannot be changed because this appointment belongs to a package.',
                'PACKAGE_SESSIONS_EXHAUSTED' => 'This package has no remaining sessions.',
                'CONSENT_REQUIRED' => 'Client consent must be signed at the store before completing this appointment.',
                'UNFINISHED_SERVICES' => 'Complete every client service first. The appointment will then complete automatically.',
            ];

            return response()->json([
                'success' => false,
                'message' => $messages[$e->getMessage()] ?? 'Failed to update appointment.',
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Failed to update appointment', [
                'appointment_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update appointment. Please try again.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE STATUS (ADMIN / MANAGEMENT / RECEPTION ONLY)
    |--------------------------------------------------------------------------
    */
    public function updateStatus(Request $request, $id)
    {
        if (! in_array(Auth::user()->role, ['admin', 'management', 'reception'])) {
            abort(403);
        }

        $request->validate([
            'status' => 'required|in:pending,confirmed,cancelled,completed,rescheduled',
            'assigned_staff_ids' => 'nullable|array',
            'assigned_staff_ids.*' => 'integer|distinct|exists:users,id',
        ]);

        if (! $this->areStaffMembers($request->input('assigned_staff_ids', []))) {
            return response()->json(['success' => false, 'message' => 'Selected user is not a staff member.'], 422);
        }

        try {
            [$appointment, $shouldNotifyCompletion] = DB::transaction(function () use ($request, $id) {

                $appointment = Appointment::with(['services.consentTemplate', 'participants.services.consentTemplate', 'consentForms'])->findOrFail($id);
                $oldStatus = $appointment->status;

                if ($request->status === 'completed' && ! $this->allRequiredConsentsSigned($appointment)) {
                    throw new \RuntimeException('CONSENT_REQUIRED');
                }
                if ($request->status === 'completed' && AppointmentParticipantService::whereHas(
                    'participant', fn ($query) => $query->where('appointment_id', $appointment->id)
                )->where('status', '!=', 'completed')->exists()) {
                    throw new \RuntimeException('UNFINISHED_SERVICES');
                }

                if (
                    $request->status === 'confirmed' &&
                    $oldStatus !== 'confirmed' &&
                    $this->confirmedCountForDate($appointment->date, $appointment->id) + max(1, (int) $appointment->party_size) > self::DAILY_CONFIRMED_LIMIT
                ) {
                    throw new \RuntimeException('DAILY_CONFIRMED_LIMIT_REACHED');
                }

                $appointment->status = $request->status;

                /*
                |--------------------------------------------------------------
                | ASSIGN / UNASSIGN STAFF
                |--------------------------------------------------------------
                */
                $appointment->save();
                $this->syncPackageConsumption($appointment, $oldStatus);
                if ($request->status === 'cancelled') {
                    $this->syncServiceAssignments($appointment, []);
                } elseif ($request->has('assigned_staff_ids')) {
                    if (! $appointment->participants()->exists()) {
                        $services = $appointment->services->isNotEmpty()
                            ? $appointment->services
                            : collect([$appointment->service])->filter();
                        $this->syncAppointmentServices($appointment, $services);
                        $this->syncAppointmentParticipants($appointment, [
                            'full_name' => $appointment->full_name,
                            'contact_number' => $appointment->contact_number,
                            'email' => $appointment->email,
                            'party_size' => max(1, (int) $appointment->party_size),
                        ], $services);
                    }
                    $this->syncServiceAssignments($appointment, [], $request->input('assigned_staff_ids', []));
                }

                return [
                    $appointment,
                    $oldStatus !== 'completed' && $appointment->status === 'completed',
                ];
            });

            if ($shouldNotifyCompletion) {
                app(AppointmentCompletionNotifier::class)->notify($appointment->fresh(['service']));
            }

        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'DAILY_CONFIRMED_LIMIT_REACHED') {
                return response()->json([
                    'success' => false,
                    'message' => 'This date already has 10 confirmed clients. Ask the client to try another date or walk in.',
                ], 422);
            }

            if ($e->getMessage() === 'PACKAGE_SESSIONS_EXHAUSTED') {
                return response()->json([
                    'success' => false,
                    'message' => 'This package has no remaining sessions.',
                ], 422);
            }

            if ($e->getMessage() === 'CONSENT_REQUIRED') {
                return response()->json([
                    'success' => false,
                    'message' => 'Client consent must be signed at the store before completing this appointment.',
                ], 422);
            }

            if ($e->getMessage() === 'UNFINISHED_SERVICES') {
                return response()->json([
                    'success' => false,
                    'message' => 'Complete every client service first. The appointment will then complete automatically.',
                ], 422);
            }

            Log::error('Failed to update appointment status', [
                'appointment_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update status. Please try again.',
            ], 500);

        } catch (\Exception $e) {
            Log::error('Failed to update appointment status', [
                'appointment_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update status. Please try again.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'status' => $appointment->status,
            'message' => 'Status updated successfully.',
        ]);
    }

    public function updateServiceAssignment(Request $request, Appointment $appointment, $participant, $service)
    {
        $validated = $request->validate([
            'staff_ids' => 'present|array',
            'staff_ids.*' => 'integer|distinct|exists:users,id',
        ]);

        abort_unless(in_array(Auth::user()->role, ['admin', 'management', 'reception'], true), 403);
        abort_unless($this->areStaffMembers($validated['staff_ids']), 422, 'Selected user is not a staff member.');

        $participant = (int) $participant;
        $service = (int) $service;

        $participantModel = $appointment->participants()->whereKey($participant)->firstOrFail();
        abort_unless($participantModel->services()->where('services.id', $service)->exists(), 404);

        DB::transaction(function () use ($appointment, $participantModel, $service, $validated) {
            AppointmentServiceAssignment::where([
                'appointment_participant_id' => $participantModel->id,
                'service_id' => $service,
            ])->delete();

            foreach ($validated['staff_ids'] as $staffId) {
                AppointmentServiceAssignment::create([
                    'appointment_participant_id' => $participantModel->id,
                    'service_id' => $service,
                    'user_id' => $staffId,
                ]);
            }

            $this->syncAssignedStaff($appointment, $appointment->serviceAssignments()->pluck('user_id')->unique()->values()->all());
        });

        $assigned = User::whereIn('id', $validated['staff_ids'])->orderBy('name')->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'message' => 'Staff assignment saved.',
            'staff' => $assigned,
            'appointment_staff' => $appointment->fresh()->assigned_staff_names,
        ]);
    }

    public function updateServiceStatus(Request $request, Appointment $appointment, $participant, $service)
    {
        $validated = $request->validate([
            'status' => 'required|in:scheduled,in_progress,completed,not_completed',
            'scheduled_date' => 'nullable|required_if:status,scheduled|date|after_or_equal:today',
            'scheduled_time' => ['nullable', 'required_if:status,scheduled', 'date_format:H:i', Rule::in($this->appointmentTimeSlots())],
            'notes' => 'nullable|string|max:500',
        ]);

        $participant = (int) $participant;
        $service = (int) $service;

        abort_unless(in_array($appointment->status, ['confirmed', 'in_progress', 'completed'], true), 422, 'Confirm the appointment before updating individual services.');

        $participantModel = $appointment->participants()->whereKey($participant)->firstOrFail();
        $line = AppointmentParticipantService::where('appointment_participant_id', $participantModel->id)
            ->where('service_id', $service)->firstOrFail();
        $user = Auth::user();
        $canManage = in_array($user->role, ['admin', 'management', 'reception'], true);
        $isAssignedStaff = $user->role === 'staff' && AppointmentServiceAssignment::where([
            'appointment_participant_id' => $participantModel->id,
            'service_id' => $service,
            'user_id' => $user->id,
        ])->exists();
        abort_unless($canManage || $isAssignedStaff, 403);

        $serviceModel = Service::withTrashed()->findOrFail($service);
        $hasAssignedStaff = AppointmentServiceAssignment::where([
            'appointment_participant_id' => $participantModel->id,
            'service_id' => $service,
        ])->exists();
        if (in_array($validated['status'], ['in_progress', 'completed'], true) && ! $hasAssignedStaff) {
            return response()->json(['success' => false, 'message' => 'Assign a staff member before starting or completing this service.'], 422);
        }
        if (in_array($validated['status'], ['in_progress', 'completed'], true) && $serviceModel->requires_consent && ! ConsentForm::where('appointment_id', $appointment->id)
            ->where('appointment_participant_id', $participantModel->id)
            ->where('consent_template_id', $serviceModel->consent_template_id)->exists()) {
            return response()->json(['success' => false, 'message' => 'Client consent must be signed before completing this service.'], 422);
        }
        if ($validated['status'] === 'scheduled' && ! in_array($line->status, ['scheduled', 'in_progress', 'not_completed'], true)) {
            return response()->json(['success' => false, 'message' => 'A completed service cannot be rescheduled.'], 422);
        }
        $oldStatus = $appointment->status;
        $fromStatus = $line->status;
        $newAppointmentId = DB::transaction(function () use ($validated, $appointment, $participantModel, $serviceModel, $service, $line, $fromStatus, $oldStatus, $user) {
            if ($validated['status'] === 'scheduled') {
                if ($this->confirmedCountForDate($validated['scheduled_date']) + 1 > self::DAILY_CONFIRMED_LIMIT) {
                    abort(422, 'The selected date is already fully booked.');
                }
                $price = (float) $line->price_at_booking;
                $newAppointment = Appointment::create([
                    'full_name' => $participantModel->display_name,
                    'contact_number' => $appointment->contact_number,
                    'email' => $appointment->email,
                    'party_size' => 1,
                    'client_id' => $appointment->client_id,
                    'service_id' => $service,
                    'service_package_id' => $appointment->service_package_id,
                    'price_at_booking' => $price,
                    'date' => $validated['scheduled_date'],
                    'time' => $validated['scheduled_time'],
                    'notes' => 'Rescheduled from appointment #'.$appointment->id.($validated['notes'] ?? '' ? ' — '.$validated['notes'] : ''),
                    'status' => 'confirmed',
                    'booking_type' => 'rescheduled',
                ]);
                $newAppointment->services()->sync([$service => ['price_at_booking' => $price]]);
                $newParticipant = $newAppointment->participants()->create(['name' => $participantModel->display_name, 'position' => 1]);
                $newParticipant->services()->sync([$service => [
                    'price_at_booking' => $price,
                    'status' => 'scheduled',
                    'scheduled_date' => $validated['scheduled_date'],
                    'scheduled_time' => $validated['scheduled_time'],
                ]]);
                $line->status = 'rescheduled';
                $line->scheduled_date = $validated['scheduled_date'];
                $line->scheduled_time = $validated['scheduled_time'];
                $line->rescheduled_to_appointment_id = $newAppointment->id;
                $line->increment('reschedule_count');
                $line->save();
                AppointmentServiceAssignment::where([
                    'appointment_participant_id' => $participantModel->id,
                    'service_id' => $service,
                ])->delete();
                $this->syncAssignedStaff($appointment, $appointment->serviceAssignments()->pluck('user_id')->unique()->values()->all());
                DB::table('appointment_service_status_logs')->insert([
                    'appointment_participant_service_id' => $line->id,
                    'user_id' => $user->id,
                    'from_status' => $fromStatus,
                    'to_status' => 'rescheduled',
                    'scheduled_date' => $validated['scheduled_date'],
                    'scheduled_time' => $validated['scheduled_time'],
                    'notes' => $validated['notes'] ?? null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                $this->syncAppointmentStatusFromServices($appointment);
                $this->syncPackageConsumption($appointment, $oldStatus);

                return $newAppointment->id;
            }

            $line->status = $validated['status'];
            $line->completed_at = $validated['status'] === 'completed' ? now() : null;
            if ($validated['status'] === 'scheduled') {
                $line->scheduled_date = $validated['scheduled_date'];
                $line->scheduled_time = $validated['scheduled_time'];
                $line->increment('reschedule_count');
            }
            $line->save();

            DB::table('appointment_service_status_logs')->insert([
                'appointment_participant_service_id' => $line->id,
                'user_id' => $user->id,
                'from_status' => $fromStatus,
                'to_status' => $validated['status'],
                'scheduled_date' => $validated['scheduled_date'] ?? $line->scheduled_date,
                'scheduled_time' => $validated['scheduled_time'] ?? $line->scheduled_time,
                'notes' => $validated['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->syncAppointmentStatusFromServices($appointment);
            $this->syncPackageConsumption($appointment, $oldStatus);

            return null;
        });

        if ($oldStatus !== 'completed' && $appointment->fresh()->status === 'completed') {
            app(AppointmentCompletionNotifier::class)->notify($appointment->fresh(['service', 'services']));
        }

        return response()->json([
            'success' => true,
            'message' => $validated['status'] === 'scheduled' ? 'Service rescheduled successfully.' : 'Service status updated.',
            'appointment_status' => $appointment->fresh()->status,
            'new_appointment_id' => $newAppointmentId,
        ]);
    }

    public function removeServiceLine(Appointment $appointment, $participant, $service)
    {
        abort_unless(in_array(Auth::user()->role, ['admin', 'management', 'reception'], true), 403);
        abort_if($appointment->service_package_id, 422, 'Package appointment services cannot be removed here.');

        $participant = (int) $participant;
        $service = (int) $service;
        $oldStatus = $appointment->status;

        DB::transaction(function () use ($appointment, $participant, $service, $oldStatus) {
            $participantModel = $appointment->participants()->whereKey($participant)->firstOrFail();
            $line = AppointmentParticipantService::where('appointment_participant_id', $participantModel->id)
                ->where('service_id', $service)
                ->firstOrFail();

            if ($line->status === 'completed') {
                abort(422, 'A completed service cannot be removed.');
            }

            if ($line->status === 'rescheduled' && $line->rescheduled_to_appointment_id) {
                abort(422, 'A rescheduled service is linked to another appointment and cannot be removed.');
            }

            if ($participantModel->services()->count() <= 1) {
                $appointment->forceFill(['status' => 'cancelled'])->save();
                $this->syncServiceAssignments($appointment, []);
                $this->syncPackageConsumption($appointment, $oldStatus);

                return;
            }

            AppointmentServiceAssignment::where([
                'appointment_participant_id' => $participantModel->id,
                'service_id' => $service,
            ])->delete();
            ConsentForm::where('appointment_id', $appointment->id)
                ->where('appointment_participant_id', $participantModel->id)
                ->where('service_id', $service)
                ->delete();
            $line->delete();

            $this->syncAppointmentServiceSummaryFromParticipants($appointment);
            $this->syncAppointmentStatusFromServices($appointment);
            $this->syncPackageConsumption($appointment, $oldStatus);
            $this->syncAssignedStaff($appointment, $appointment->serviceAssignments()->pluck('user_id')->unique()->values()->all());
            $this->refreshAppointmentBilling($appointment);
        });

        return response()->json([
            'success' => true,
            'message' => $appointment->fresh()->status === 'cancelled'
                ? 'Appointment cancelled because no services remain.'
                : 'Service removed from this client.',
            'appointment_status' => $appointment->fresh()->status,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW
    |--------------------------------------------------------------------------
    */
    public function show($id)
    {
        $appointment = Appointment::findOrFail($id);
        $this->authorizeAppointmentAccess($appointment);

        return response()->json($appointment);
    }

    public function consentSignature($id)
    {
        $appointment = Appointment::with('consentForm')->findOrFail($id);
        $this->authorizeAppointmentAccess($appointment);

        abort_unless($appointment->consentForm, 404);
        $path = $appointment->consentForm->signature_path;

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path);
        }

        // Temporary compatibility for signatures created before private storage was introduced.
        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path);
    }

    public function signedConsentSignature(ConsentForm $consent)
    {
        $this->authorizeAppointmentAccess($consent->appointment);
        $path = $consent->signature_path;
        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path);
        }
        abort_unless(Storage::disk('public')->exists($path), 404);
        return Storage::disk('public')->response($path);
    }

    public function storeConsent(Request $request, $id)
    {
        $validated = $request->validate([
            'consent_accepted' => 'accepted',
            'consent_signature' => 'required|string|max:3000000',
            'participant_id' => 'nullable|integer|exists:appointment_participants,id',
            'service_id' => 'nullable|integer|exists:services,id',
            'consent_template_id' => 'nullable|integer|exists:consent_templates,id',
            'intake_details' => 'nullable|array',
            'client_information' => 'nullable|array',
            'client_information.full_name' => 'required_with:client_information|string|min:2|max:255',
            'client_information.contact_number' => 'required_with:client_information|string|max:30',
            'client_information.email' => 'nullable|email|max:255',
            'intake_details.date_of_birth' => 'nullable|date|before:today',
            'intake_details.emergency_contact' => 'nullable|string|max:255',
            'intake_details.pregnant_or_breastfeeding' => 'nullable|boolean',
            'intake_details.allergies' => 'nullable|boolean',
            'intake_details.uses_prescription_skincare' => 'nullable|boolean',
            'intake_details.skin_conditions' => 'nullable|boolean',
            'intake_details.recent_facial_procedures' => 'nullable|boolean',
            'intake_details.details' => 'nullable|string|max:2000',
        ]);
        // Consent Blade forms have different field sets. Preserve their complete
        // JSON payload after validating the shared fields above and bounding size.
        $intakeDetails = $request->input('intake_details');
        if ($intakeDetails !== null) {
            if (! is_array($intakeDetails) || strlen(json_encode($intakeDetails)) > 20000) {
                return response()->json(['success' => false, 'message' => 'The consent form details are invalid or too large.'], 422);
            }
            array_walk_recursive($intakeDetails, function (&$value) {
                if (is_string($value)) $value = mb_substr(trim($value), 0, 2000);
            });
        }
        $appointment = Appointment::with(['participants.services.consentTemplate', 'consentForms'])->findOrFail($id);
        $this->authorizeAppointmentAccess($appointment);
        $participant = ! empty($validated['participant_id'])
            ? $appointment->participants->firstWhere('id', (int) $validated['participant_id'])
            : $appointment->participants->first();
        $templateId = $validated['consent_template_id'] ?? null;
        $serviceId = $validated['service_id'] ?? null;
        $service = $participant?->services->first(function ($service) use ($serviceId, $templateId) {
            if (! $service->requires_consent) {
                return false;
            }

            if ($serviceId !== null && (int) $service->id !== (int) $serviceId) {
                return false;
            }

            return $templateId === null || (int) $service->consent_template_id === (int) $templateId;
        });
        if (! $participant || ! $service) return response()->json(['success' => false, 'message' => 'That consent is not required for this client.'], 422);
        $hasAssignedStaff = $appointment->serviceAssignments()
            ->where('appointment_participant_id', $participant->id)
            ->where('service_id', $service->id)
            ->exists();
        if (! $hasAssignedStaff) {
            return response()->json(['success' => false, 'message' => 'Assign staff to this service before completing consent.'], 422);
        }
        $template = $service->consentTemplate;
        if ($appointment->consentForms->contains(fn ($consent) => (int) $consent->appointment_participant_id === $participant->id && (int) ($consent->service_id ?? 0) === (int) $service->id)) {
            return response()->json(['success' => false, 'message' => 'This consent has already been signed.'], 422);
        }
        $this->storeConsentIfRequired($appointment, $service, $validated['consent_signature'], $participant, $template, $intakeDetails, $validated['client_information'] ?? null);

        return response()->json(['success' => true, 'message' => 'Consent saved successfully.']);
    }

    public function searchClients(Request $request)
    {
        $search = trim(str_replace(['%', '_'], '', (string) $request->query('q')));
        if (mb_strlen($search) < 2) {
            return response()->json([]);
        }

        return response()->json(
            Client::query()
                ->with(['servicePackages' => fn ($query) => $query
                    ->where('status', 'active')
                    ->whereColumn('used_sessions', '<', 'total_sessions')
                    ->with('service')])
                ->withCount(['appointments' => function ($query) {
                    $query->whereColumn('appointments.full_name', 'clients.full_name');
                }])
                ->where(function ($query) use ($search) {
                    $query->where('full_name', 'like', "%{$search}%")
                        ->orWhere('contact_number', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })
                ->orderByDesc('appointments_count')
                ->orderBy('full_name')
                ->limit(8)
                ->get(['id', 'full_name', 'contact_number', 'email', 'photo_path'])
        );
    }

    /*
    |--------------------------------------------------------------------------
    | WALK-IN BOOKING
    |--------------------------------------------------------------------------
    */
    public function storeWalkIn(Request $request)
    {
        if (! in_array(Auth::user()->role, ['admin', 'management', 'reception'])) {
            abort(403);
        }

        $request->merge([
            'contact_number' => preg_replace('/\s+/', '', (string) $request->input('contact_number')),
            'service_ids' => $request->input('service_ids', $request->filled('service_id') ? [$request->input('service_id')] : []),
            'party_size' => $request->input('party_size', 1),
        ]);

        $validated = $request->validate([
            'full_name' => 'required|string|min:2|max:255',
            'contact_number' => ['required', 'string', 'max:20', 'regex:/^(\+63|0)9\d{9}$/'],
            'email' => 'nullable|email|max:255',
            'party_size' => 'required|integer|min:1|max:10',
            'client_id' => 'nullable|integer|exists:clients,id',
            'service_package_id' => 'nullable|integer|exists:service_packages,id',
            'service_ids' => 'required|array|min:1',
            'service_ids.*' => 'integer|distinct|exists:services,id',
            'date' => 'required|date',
            'time' => ['required', 'date_format:H:i', Rule::in($this->appointmentTimeSlots())],
            'assigned_staff_ids' => 'nullable|array',
            'assigned_staff_ids.*' => 'integer|distinct|exists:users,id',
            'consent_accepted' => 'nullable|boolean',
            'consent_signature' => 'nullable|string|max:3000000',
        ], [
            'contact_number.regex' => 'Please enter a valid PH mobile number, for example 09171234567.',
            'date.after_or_equal' => 'Please choose today or a future date.',
        ]);

        $services = Service::whereIn('id', $validated['service_ids'])->get();
        $service = $services->first();
        $consentService = $services->firstWhere('requires_consent', true);
        if (! empty($validated['service_package_id']) && ($services->count() > 1 || $validated['party_size'] > 1)) {
            return response()->json(['success' => false, 'message' => 'A service package can only be used for one client and one service.'], 422);
        }
        if (empty($validated['service_package_id']) && $services->contains(fn ($item) => ! $item->is_active)) {
            return response()->json(['success' => false, 'message' => 'The selected service is not available.'], 422);
        }
        if ($services->contains(fn ($item) => (int) $item->session_count > 1)
            && $validated['party_size'] > 1) {
            return response()->json(['success' => false, 'message' => 'A multi-session package can only be booked for one client.'], 422);
        }
        if (! $this->areStaffMembers($validated['assigned_staff_ids'] ?? [])) {
            return response()->json(['success' => false, 'message' => 'Selected user is not a staff member.'], 422);
        }

        try {
            $appointment = DB::transaction(function () use ($validated, $service, $services, $consentService) {
                $client = $this->resolveClient(
                    $validated,
                    $validated['client_id'] ?? null,
                    empty($validated['client_id'])
                );
                $appointment = Appointment::create([
                    'full_name' => $validated['full_name'],
                    'contact_number' => $validated['contact_number'],
                    'email' => $validated['email'] ?? null,
                    'party_size' => $validated['party_size'],
                    'client_id' => $client->id,
                    'service_id' => $service->id,
                    'price_at_booking' => $services->sum('price') * $validated['party_size'],
                    'date' => $validated['date'],
                    'time' => $validated['time'],
                    'status' => 'confirmed',
                    'booking_type' => 'walk-in',
                ]);

                $this->syncAppointmentServices($appointment, $services);
                $this->syncAppointmentParticipants($appointment, $validated, $services);

                $this->attachServicePackage(
                    $appointment,
                    $services->first(fn ($item) => (int) $item->session_count > 1) ?? $service,
                    $client,
                    isset($validated['service_package_id']) ? (int) $validated['service_package_id'] : null
                );

                $this->syncServiceAssignments($appointment, [], $validated['assigned_staff_ids'] ?? []);

                return $appointment;
            });

            return response()->json([
                'success' => true,
                'message' => 'Walk-in appointment created successfully.',
                'appointment' => $appointment,
            ]);

        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'INVALID_SERVICE_PACKAGE') {
                return response()->json([
                    'success' => false,
                    'message' => 'The selected package is unavailable or does not belong to this client and service.',
                ], 422);
            }

            if ($e->getMessage() === 'DAILY_CONFIRMED_LIMIT_REACHED') {
                return response()->json([
                    'success' => false,
                    'message' => 'This date already has 10 confirmed clients. Please choose another date.',
                ], 422);
            }

            Log::error('Failed to create walk-in appointment', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create walk-in appointment. Please try again.',
            ], 500);

        } catch (\Exception $e) {
            Log::error('Failed to create walk-in appointment', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create walk-in appointment. Please try again.',
            ], 500);
        }
    }

    private function confirmedCountForDate(string $date, ?int $excludeAppointmentId = null): int
    {
        $query = Appointment::query()
            ->whereDate('date', $date)
            ->whereIn('status', ['confirmed', 'in_progress'])
            ->where(function ($query) {
                $query->where('booking_type', 'online')
                    ->orWhereNull('booking_type');
            })
            ->when($excludeAppointmentId, fn ($query) => $query->where('id', '!=', $excludeAppointmentId));

        if (DB::connection()->transactionLevel() > 0) {
            $query->lockForUpdate();
        }

        return (int) $query->get(['party_size'])->sum(fn ($appointment) => max(1, (int) $appointment->party_size));
    }

    private function appointmentTimeSlots(): array
    {
        return collect(range(9 * 60, 19 * 60, 30))
            ->map(fn (int $minutes) => sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60))
            ->all();
    }

    private function isStaffMember(int $userId): bool
    {
        return User::where('id', $userId)->where('role', 'staff')->exists();
    }

    private function areStaffMembers(array $userIds): bool
    {
        if ($userIds === []) {
            return true;
        }

        return User::whereIn('id', $userIds)->where('role', 'staff')->count() === count($userIds);
    }

    private function resolveClient(array $data, ?int $clientId = null, bool $forceNew = false): Client
    {
        $contact = $this->normalizeContactNumber($data['contact_number']);
        $user = User::query()
            ->where('role', 'customer')
            ->whereIn('phone', array_unique([$contact, $data['contact_number']]))
            ->where('name', $data['full_name'])
            ->first();

        $client = $forceNew
            ? new Client
            : (($clientId ? Client::findOrFail($clientId) : null)
                ?? ($user?->client)
                ?? Client::where('contact_number', $contact)
                    ->where('full_name', $data['full_name'])
                    ->first()
                ?? new Client);

        $client->fill([
            'user_id' => $user?->id ?? $client->user_id,
            'full_name' => $data['full_name'],
            'contact_number' => $contact,
            'email' => $data['email'] ?? $client->email,
        ])->save();

        return $client;
    }

    private function normalizeContactNumber(string $contact): string
    {
        $contact = preg_replace('/\s+/', '', $contact);

        return str_starts_with($contact, '+63') ? '0'.substr($contact, 3) : $contact;
    }

    private function attachServicePackage(Appointment $appointment, Service $service, Client $client, ?int $packageId = null): void
    {
        if ($packageId) {
            $package = ServicePackage::lockForUpdate()->findOrFail($packageId);
            if ($package->client_id !== $client->id
                || $package->service_id !== $service->id
                || $package->status !== 'active'
                || $package->available_sessions < 1) {
                throw new \RuntimeException('INVALID_SERVICE_PACKAGE');
            }

            $appointment->update([
                'service_package_id' => $package->id,
                'price_at_booking' => 0,
            ]);

            return;
        }

        if ((int) $service->session_count <= 1) {
            return;
        }

        $package = ServicePackage::create([
            'client_id' => $client->id,
            'service_id' => $service->id,
            'total_sessions' => $service->session_count,
            'used_sessions' => 0,
            'total_price' => $service->price,
            'status' => 'active',
        ]);

        $appointment->update(['service_package_id' => $package->id]);
    }

    private function syncPackageConsumption(Appointment $appointment, string $oldStatus): void
    {
        if (! $appointment->service_package_id) {
            return;
        }

        $package = ServicePackage::lockForUpdate()->findOrFail($appointment->service_package_id);

        if ($oldStatus !== 'completed' && $appointment->status === 'completed' && ! $appointment->package_session_consumed) {
            if ($package->remaining_sessions < 1) {
                throw new \RuntimeException('PACKAGE_SESSIONS_EXHAUSTED');
            }
            $package->increment('used_sessions');
            $appointment->update(['package_session_consumed' => true]);
        } elseif ($oldStatus === 'completed' && $appointment->status !== 'completed' && $appointment->package_session_consumed) {
            $package->decrement('used_sessions');
            $appointment->update(['package_session_consumed' => false]);
        }

        $package->refresh();
        $package->update(['status' => $package->remaining_sessions === 0 ? 'completed' : 'active']);
    }

    private function syncAssignedStaff(Appointment $appointment, array $userIds): void
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));
        $appointment->assignedStaffMembers()->sync($userIds);
    }

    private function syncAppointmentStatusFromServices(Appointment $appointment): void
    {
        $lines = AppointmentParticipantService::whereHas(
            'participant', fn ($query) => $query->where('appointment_id', $appointment->id)
        )->pluck('status');

        $hasActive = $lines->contains(fn ($status) => in_array($status, ['scheduled', 'in_progress', 'not_completed'], true));
        $hasInProgress = $lines->contains('in_progress');
        $hasCompleted = $lines->contains('completed');
        $hasRescheduled = $lines->contains('rescheduled');

        $appointment->status = $hasActive
            ? ($hasInProgress ? 'in_progress' : 'confirmed')
            : ($hasCompleted ? 'completed' : ($hasRescheduled ? 'rescheduled' : 'cancelled'));
        $appointment->save();
    }

    private function syncServiceAssignments(Appointment $appointment, array $assignments, ?array $fallbackStaffIds = null): void
    {
        $appointment->load('participants.services');
        AppointmentServiceAssignment::whereHas(
            'participant',
            fn ($query) => $query->where('appointment_id', $appointment->id)
        )->delete();
        $allStaffIds = collect();

        foreach ($appointment->participants as $participant) {
            $participantAssignments = $assignments[$participant->position] ?? [];
            foreach ($participant->services as $service) {
                $staffIds = $fallbackStaffIds !== null
                    ? $fallbackStaffIds
                    : ($participantAssignments[$service->id] ?? []);
                $staffIds = collect($staffIds)->map(fn ($id) => (int) $id)->unique()->values();

                foreach ($staffIds as $staffId) {
                    AppointmentServiceAssignment::create([
                        'appointment_participant_id' => $participant->id,
                        'service_id' => $service->id,
                        'user_id' => $staffId,
                    ]);
                }

                $allStaffIds = $allStaffIds->merge($staffIds);
            }
        }

        // Compatibility summary for existing dashboards, staff authorization,
        // invoices, and reports. Detailed records live in service assignments.
        $this->syncAssignedStaff($appointment, $allStaffIds->unique()->values()->all());
    }

    private function syncAppointmentServices(Appointment $appointment, $services): void
    {
        $appointment->services()->sync($services->mapWithKeys(fn ($service) => [
            $service->id => ['price_at_booking' => $service->price],
        ])->all());
    }

    private function syncAppointmentServiceSummaryFromParticipants(Appointment $appointment): void
    {
        $appointment->load('participants.services');
        $services = $appointment->participants
            ->flatMap(fn ($participant) => $participant->services)
            ->unique('id')
            ->values();

        $appointment->services()->sync($services->mapWithKeys(fn ($service) => [
            $service->id => ['price_at_booking' => $service->pivot->price_at_booking ?? $service->price],
        ])->all());

        $appointment->forceFill([
            'service_id' => $services->first()?->id,
            'price_at_booking' => (float) $appointment->fresh(['participants.services'])->services_total,
        ])->save();
    }

    private function appendMissingParticipantServices(Appointment $appointment, array $validated, $services): void
    {
        $prices = $services->pluck('price', 'id');
        $appointment->load('participants.services');

        foreach ($validated['participants'] ?? [] as $index => $participantData) {
            $participant = $appointment->participants->firstWhere('position', $index + 1);
            if (! $participant) {
                continue;
            }

            $participant->update([
                'name' => $participantData['name'] ?: ($index === 0 ? $validated['full_name'] : 'Client '.($index + 1)),
            ]);

            $existingIds = $participant->services->pluck('id')->map(fn ($id) => (int) $id);
            $newIds = collect($participantData['service_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->reject(fn ($id) => $existingIds->contains($id));

            foreach ($newIds as $serviceId) {
                $participant->services()->attach($serviceId, [
                    'price_at_booking' => $prices[(int) $serviceId] ?? 0,
                    'status' => 'scheduled',
                ]);
            }
        }

        $this->syncAppointmentServiceSummaryFromParticipants($appointment);
        $this->syncAppointmentStatusFromServices($appointment);
    }

    private function refreshAppointmentBilling(Appointment $appointment): void
    {
        $invoice = $appointment->fresh(['invoice', 'participants.services'])->invoice;
        if (! $invoice) {
            return;
        }

        $serviceTotal = (float) $appointment->fresh(['participants.services'])->services_total;
        $addOnTotal = (float) $invoice->addOns()->selectRaw('COALESCE(SUM(quantity * unit_price), 0) as aggregate')->value('aggregate');
        $discountAmount = (float) $invoice->discount_amount;
        $grandTotal = max(0, $serviceTotal + $addOnTotal - $discountAmount);

        $invoice->forceFill([
            'service_total' => $serviceTotal,
            'grand_total' => $grandTotal,
            'status' => (float) $invoice->amount_paid >= $grandTotal ? 'paid' : ((float) $invoice->amount_paid > 0 ? 'partially_paid' : 'unpaid'),
        ])->save();
    }

    private function participantBookingTotal(array $validated, $services): float
    {
        $prices = $services->pluck('price', 'id');
        if (! empty($validated['participants'])) {
            return (float) collect($validated['participants'])->sum(fn ($participant) => collect($participant['service_ids'])->unique()->sum(fn ($id) => (float) ($prices[(int) $id] ?? 0))
            );
        }

        return (float) $services->sum('price') * max(1, (int) $validated['party_size']);
    }

    private function syncAppointmentParticipants(Appointment $appointment, array $validated, $services): void
    {
        $participants = ! empty($validated['participants'])
            ? collect($validated['participants'])->values()
            : collect(range(1, max(1, (int) $validated['party_size'])))->map(fn ($position) => [
                'name' => $position === 1 ? $validated['full_name'] : null,
                'service_ids' => $services->pluck('id')->all(),
            ]);
        $prices = $services->pluck('price', 'id');

        $appointment->participants()->delete();
        foreach ($participants as $index => $data) {
            $participantName = filled($data['name'] ?? null) ? $data['name'] : ($index === 0 ? $validated['full_name'] : null);
            if (filled($participantName)) {
                $client = $this->resolveClient([
                    'full_name' => $participantName,
                    'contact_number' => $validated['contact_number'],
                    'email' => $index === 0 ? ($validated['email'] ?? null) : null,
                ]);
            } else {
                $client = null;
            }

            $participant = $appointment->participants()->create([
                'client_id' => $client?->id,
                'name' => $participantName,
                'position' => $index + 1,
            ]);
            $lineDefaults = $appointment->status === 'completed'
                ? ['status' => 'completed', 'completed_at' => now()]
                : ['status' => 'scheduled'];
            $participant->services()->sync(collect($data['service_ids'])->unique()->mapWithKeys(fn ($id) => [
                (int) $id => array_merge(['price_at_booking' => $prices[(int) $id]], $lineDefaults),
            ])->all());
        }
    }

    private function storeConsentIfRequired(Appointment $appointment, Service $service, ?string $signatureData, ?AppointmentParticipant $participant = null, ?ConsentTemplate $template = null, ?array $intakeDetails = null, ?array $clientInformation = null): void
    {
        if (! $service->requires_consent) {
            return;
        }

        if (! $signatureData || ! preg_match('/^data:image\/png;base64,/', $signatureData)) {
            throw new \InvalidArgumentException('A valid signature is required.');
        }

        $image = base64_decode(preg_replace('/^data:image\/png;base64,/', '', $signatureData), true);
        if ($image === false) {
            throw new \InvalidArgumentException('The signature could not be saved.');
        }

        if (strlen($image) > 2 * 1024 * 1024) {
            throw new \InvalidArgumentException('The signature image is too large.');
        }

        $path = 'consent-signatures/appointment-'.$appointment->id.'-'.now()->format('YmdHis').'.png';
        Storage::disk('local')->put($path, $image);

        ConsentForm::create([
            'appointment_id' => $appointment->id,
            'appointment_participant_id' => $participant?->id,
            'service_id' => $service->id,
            'consent_template_id' => $template?->id,
            'template_name' => $template?->name,
            'full_name' => $clientInformation['full_name'] ?? $participant?->display_name ?? $appointment->full_name,
            'contact_number' => $clientInformation['contact_number'] ?? $appointment->contact_number,
            'email' => $clientInformation['email'] ?? $appointment->email,
            'intake_details' => $intakeDetails,
            'consent_text' => $template?->terms ?? $this->consentText($service),
            'signature_path' => $path,
            'signed_at' => now(),
        ]);
    }

    private function consentRequirements(Appointment $appointment)
    {
        $signed = $appointment->consentForms->keyBy(fn ($consent) => ($consent->appointment_participant_id ?? 0).':'.($consent->service_id ?? 0));

        return $appointment->participants->flatMap(function ($participant) use ($signed) {
            return $participant->services->where('requires_consent', true)->map(function ($service) use ($participant, $signed) {
                $template = $service->consentTemplate;

                return [
                    'participant_id' => $participant->id,
                    'participant_name' => $participant->display_name,
                    'service_id' => $service->id,
                    'service_name' => $service->name,
                    'template_id' => $template?->id,
                    'template_name' => $template?->name ?? $service->name,
                    'form_key' => $template?->form_key,
                    'terms' => $template?->terms ?? $this->consentText($service),
                    'services' => $service->name,
                    'staff_name' => $participant->serviceAssignments
                        ->where('service_id', $service->id)
                        ->map(fn ($assignment) => $assignment->staff?->name)
                        ->filter()->unique()->join(', '),
                    'signed' => $signed->has($participant->id.':'.$service->id),
                ];
            });
        })->values();
    }

    private function allRequiredConsentsSigned(Appointment $appointment): bool
    {
        $requirements = $this->consentRequirements($appointment);
        return $requirements->isEmpty() || $requirements->every(fn ($requirement) => $requirement['signed']);
    }

    private function consentText(Service $service): string
    {
        return implode("\n", [
            "Consent for {$service->name}:",
            'I voluntarily request the selected service.',
            'I have disclosed relevant allergies, health conditions, medications, pregnancy, or skin and nail concerns.',
            'I understand the service has been explained to me and I may ask questions or stop the service at any time.',
            'I agree to follow the aftercare guidance provided by Martinis and Manicures.',
            'I have read and agree to these statements.',
        ]);
    }

    private function authorizeAppointmentAccess(Appointment $appointment): void
    {
        $user = Auth::user();
        $isPrivileged = in_array($user->role, ['admin', 'management', 'reception'])
            || ($user->role === 'staff' && $appointment->assignedStaffMembers()->where('users.id', $user->id)->exists());
        $isOwner = $user->role === 'customer'
            && $appointment->client()->where('user_id', $user->id)->exists();

        abort_unless($isPrivileged || $isOwner, 403);
    }
}
