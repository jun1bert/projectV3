<?php

use App\Models\Appointment;
use App\Models\AppointmentServiceAssignment;
use App\Models\ConsentTemplate;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('books two services in one appointment and snapshots their combined price', function () {
    $services = collect([
        Service::create(['name' => 'Manicure', 'category' => 'Nails', 'price' => 450, 'is_active' => true]),
        Service::create(['name' => 'Pedicure', 'category' => 'Nails', 'price' => 650, 'is_active' => true]),
    ]);

    $this->post(route('appointments.store'), [
        'full_name' => 'Multiple Service Client',
        'contact_number' => '09171234567',
        'service_ids' => $services->pluck('id')->all(),
        'date' => now()->addDay()->toDateString(),
        'time' => '09:00',
    ])->assertRedirect('/?booking=success#book');

    $appointment = Appointment::with('services')->firstOrFail();

    expect($appointment->services)->toHaveCount(2)
        ->and($appointment->services_total)->toBe(1100.0)
        ->and((float) $appointment->price_at_booking)->toBe(1100.0);
});

it('only accepts appointment start times from nine am through seven pm', function () {
    $service = Service::create(['name' => 'Business Hours Service', 'category' => 'Spa', 'price' => 500, 'is_active' => true]);

    $this->from('/#book')->post(route('appointments.store'), [
        'full_name' => 'Early Client', 'contact_number' => '09171234001',
        'service_ids' => [$service->id], 'date' => now()->addDay()->toDateString(), 'time' => '08:30',
    ])->assertSessionHasErrors('time');

    $this->post(route('appointments.store'), [
        'full_name' => 'Closing Client', 'contact_number' => '09171234002',
        'service_ids' => [$service->id], 'date' => now()->addDays(2)->toDateString(), 'time' => '19:00',
    ])->assertRedirect('/?booking=success#book');

    expect(Appointment::where('full_name', 'Early Client')->exists())->toBeFalse()
        ->and(Appointment::where('full_name', 'Closing Client')->exists())->toBeTrue();
});

it('shows a confirmation screen after a public booking instead of returning to instructions', function () {
    $service = Service::create(['name' => 'Confirmation Service', 'category' => 'Spa', 'price' => 500, 'is_active' => true]);

    $this->post(route('appointments.store'), [
        'full_name' => 'Confirmed Screen Client', 'contact_number' => '09171234003',
        'service_ids' => [$service->id], 'date' => now()->addDays(3)->toDateString(), 'time' => '10:00',
    ])->assertRedirect('/?booking=success#book');

    $this->get('/')->assertOk()
        ->assertSee('Request received')->assertSee('Thank you for booking');
});

it('books a group and accepts payment for selected clients', function () {
    $service = Service::create([
        'name' => 'Group Spa Service',
        'category' => 'Spa',
        'price' => 500,
        'is_active' => true,
    ]);

    $this->post(route('appointments.store'), [
        'full_name' => 'Group Client',
        'contact_number' => '09171234568',
        'service_ids' => [$service->id],
        'party_size' => 3,
        'date' => now()->addDay()->toDateString(),
        'time' => '09:30',
    ])->assertRedirect('/?booking=success#book');

    $appointment = Appointment::firstOrFail();
    $appointment->update(['status' => 'completed']);
    $reception = User::factory()->create(['role' => 'reception']);

    $this->actingAs($reception)->postJson(route('appointments.payment.store', $appointment), [
        'method' => 'cash',
        'payment_type' => 'per_client',
        'client_count' => 2,
    ])->assertOk();

    $appointment->refresh();
    expect($appointment->party_size)->toBe(3)
        ->and($appointment->billing_invoice->grand_total)->toEqual('1500.00')
        ->and($appointment->billing_invoice->amount_paid)->toEqual('1000.00')
        ->and($appointment->billing_invoice->payments->first()->client_count)->toBe(2);
});

it('allows a multi-session package with other services for one client only', function () {
    $package = Service::create([
        'name' => 'Five Session Package',
        'category' => 'Spa',
        'price' => 5000,
        'session_count' => 5,
        'is_active' => true,
    ]);
    $addOn = Service::create([
        'name' => 'Same Client Add On',
        'category' => 'Spa',
        'price' => 700,
        'is_active' => true,
    ]);

    $this->post(route('appointments.store'), [
        'full_name' => 'Package Client',
        'contact_number' => '09171234570',
        'service_ids' => [$addOn->id, $package->id],
        'party_size' => 1,
        'date' => now()->addDay()->toDateString(),
        'time' => '13:00',
    ])->assertRedirect('/?booking=success#book');

    $appointment = Appointment::with('participants.services')->firstOrFail();
    expect($appointment->party_size)->toBe(1)
        ->and($appointment->participants)->toHaveCount(1)
        ->and($appointment->participants[0]->services)->toHaveCount(2)
        ->and($appointment->servicePackage?->service_id)->toBe($package->id)
        ->and((float) $appointment->price_at_booking)->toBe(5700.0);
});

it('rejects a multi-session package in a group booking', function () {
    $service = Service::create([
        'name' => 'Group Blocked Package',
        'category' => 'Spa',
        'price' => 5000,
        'session_count' => 5,
        'is_active' => true,
    ]);

    $this->from('/#book')->post(route('appointments.store'), [
        'full_name' => 'Blocked Package Client',
        'contact_number' => '09171234571',
        'participants' => [
            ['name' => 'Blocked Package Client', 'service_ids' => [$service->id]],
            ['name' => 'Guest Client', 'service_ids' => [$service->id]],
        ],
        'date' => now()->addDay()->toDateString(),
        'time' => '13:30',
    ])->assertSessionHasErrors('service_ids');

    expect(Appointment::where('full_name', 'Blocked Package Client')->exists())->toBeFalse();
});

it('assigns different services to each client and charges the selected client total', function () {
    $serviceOne = Service::create(['name' => 'Manicure', 'category' => 'Nails', 'price' => 400, 'is_active' => true]);
    $serviceTwo = Service::create(['name' => 'Pedicure', 'category' => 'Nails', 'price' => 600, 'is_active' => true]);
    $reception = User::factory()->create(['role' => 'reception']);

    $this->post(route('appointments.store'), [
        'full_name' => 'Primary Client',
        'contact_number' => '09171234569',
        'participants' => [
            ['name' => 'Primary Client', 'service_ids' => [$serviceOne->id, $serviceTwo->id]],
            ['name' => 'Second Client', 'service_ids' => [$serviceTwo->id]],
        ],
        'date' => now()->addDay()->toDateString(),
        'time' => '10:00',
    ])->assertRedirect('/?booking=success#book');

    $appointment = Appointment::with('participants.services')->firstOrFail();
    expect($appointment->price_at_booking)->toEqual('1600.00')
        ->and($appointment->participants[0]->total)->toBe(1000.0)
        ->and($appointment->participants[1]->total)->toBe(600.0);

    $appointment->update(['status' => 'completed']);
    $this->actingAs($reception)->postJson(route('appointments.payment.store', $appointment), [
        'method' => 'cash',
        'payment_type' => 'per_client',
        'client_count' => 1,
        'participant_ids' => [$appointment->participants[1]->id],
    ])->assertOk();

    expect((float) $appointment->fresh()->billing_invoice->amount_paid)->toBe(600.0);
});

it('defers required consent until the client arrives at the store', function () {
    $service = Service::create(['name' => 'Consent Service', 'category' => 'Spa', 'price' => 800, 'is_active' => true, 'requires_consent' => true]);

    $this->post(route('appointments.store'), [
        'full_name' => 'Arriving Client', 'contact_number' => '09171234560',
        'service_ids' => [$service->id], 'date' => now()->addDay()->toDateString(), 'time' => '11:00',
    ])->assertRedirect('/?booking=success#book');

    $appointment = Appointment::firstOrFail();
    expect($appointment->consentForm)->toBeNull();

    $reception = User::factory()->create(['role' => 'reception']);
    $staff = User::factory()->create(['role' => 'staff']);
    $participant = $appointment->participants()->firstOrFail();
    AppointmentServiceAssignment::create(['appointment_participant_id' => $participant->id, 'service_id' => $service->id, 'user_id' => $staff->id]);
    $this->actingAs($reception)->postJson(route('appointments.consent.store', $appointment), [
        'consent_accepted' => true,
        'consent_signature' => 'data:image/png;base64,'.base64_encode('signature'),
    ])->assertOk();

    expect($appointment->fresh()->consentForm)->not->toBeNull();
});

it('stores separate consent records for each service even when they share the same template', function () {
    $template = ConsentTemplate::create(['name' => 'Shared Consent', 'terms' => 'Shared terms.', 'is_active' => true]);
    $serviceOne = Service::create(['name' => 'Service One', 'category' => 'Skin', 'price' => 800, 'is_active' => true, 'requires_consent' => true, 'consent_template_id' => $template->id]);
    $serviceTwo = Service::create(['name' => 'Service Two', 'category' => 'Skin', 'price' => 500, 'is_active' => true, 'requires_consent' => true, 'consent_template_id' => $template->id]);

    $this->post(route('appointments.store'), [
        'full_name' => 'Service-Based Client', 'contact_number' => '09171234562',
        'participants' => [
            ['name' => 'Service-Based Client', 'service_ids' => [$serviceOne->id, $serviceTwo->id]],
        ],
        'date' => now()->addDay()->toDateString(), 'time' => '12:00',
    ])->assertRedirect('/?booking=success#book');

    $appointment = Appointment::with('participants')->firstOrFail();
    $reception = User::factory()->create(['role' => 'reception']);
    $staff = User::factory()->create(['role' => 'staff']);
    foreach ([$serviceOne, $serviceTwo] as $service) {
        AppointmentServiceAssignment::create(['appointment_participant_id' => $appointment->participants[0]->id, 'service_id' => $service->id, 'user_id' => $staff->id]);
    }
    $signature = 'data:image/png;base64,'.base64_encode('signature');

    $this->actingAs($reception)->postJson(route('appointments.consent.store', $appointment), [
        'consent_accepted' => true, 'consent_signature' => $signature,
        'participant_id' => $appointment->participants[0]->id, 'service_id' => $serviceOne->id,
    ])->assertOk();

    $this->actingAs($reception)->postJson(route('appointments.consent.store', $appointment), [
        'consent_accepted' => true, 'consent_signature' => $signature,
        'participant_id' => $appointment->participants[0]->id, 'service_id' => $serviceTwo->id,
    ])->assertOk();

    expect($appointment->fresh()->consentForms)->toHaveCount(2)
        ->and($appointment->fresh()->consentForms->pluck('service_id')->all())->toEqual([$serviceOne->id, $serviceTwo->id]);
});

it('stores separate immutable consent templates for every group participant', function () {
    $facial = ConsentTemplate::create(['name' => 'Facial Consent', 'terms' => 'Original facial terms.', 'is_active' => true]);
    $waxing = ConsentTemplate::create(['name' => 'Waxing Consent', 'terms' => 'Original waxing terms.', 'is_active' => true]);
    $facialService = Service::create(['name' => 'Facial', 'category' => 'Skin', 'price' => 800, 'is_active' => true, 'requires_consent' => true, 'consent_template_id' => $facial->id]);
    $waxingService = Service::create(['name' => 'Waxing', 'category' => 'Skin', 'price' => 500, 'is_active' => true, 'requires_consent' => true, 'consent_template_id' => $waxing->id]);

    $this->post(route('appointments.store'), [
        'full_name' => 'Primary Client', 'contact_number' => '09171234561',
        'participants' => [
            ['name' => 'Primary Client', 'service_ids' => [$facialService->id, $waxingService->id]],
            ['name' => 'Guest Client', 'service_ids' => [$facialService->id]],
        ],
        'date' => now()->addDay()->toDateString(), 'time' => '11:30',
    ])->assertRedirect('/?booking=success#book');

    $appointment = Appointment::with('participants')->firstOrFail();
    $reception = User::factory()->create(['role' => 'reception']);
    $staff = User::factory()->create(['role' => 'staff']);
    foreach ([
        [$appointment->participants[0], $facialService],
        [$appointment->participants[0], $waxingService],
        [$appointment->participants[1], $facialService],
    ] as [$participant, $service]) {
        AppointmentServiceAssignment::create(['appointment_participant_id' => $participant->id, 'service_id' => $service->id, 'user_id' => $staff->id]);
    }
    $signature = 'data:image/png;base64,'.base64_encode('signature');
    foreach ([
        [$appointment->participants[0], $facial],
        [$appointment->participants[0], $waxing],
        [$appointment->participants[1], $facial],
    ] as [$participant, $template]) {
        $this->actingAs($reception)->postJson(route('appointments.consent.store', $appointment), [
            'consent_accepted' => true, 'consent_signature' => $signature,
            'participant_id' => $participant->id, 'consent_template_id' => $template->id,
        ])->assertOk();
    }

    $facial->update(['terms' => 'New terms for future signatures.']);
    $appointment->load('consentForms');
    expect($appointment->consentForms)->toHaveCount(3)
        ->and($appointment->consentForms->where('consent_template_id', $facial->id)->pluck('consent_text')->unique()->all())
        ->toBe(['Original facial terms.']);
});

it('counts every group member against the daily online capacity', function () {
    $service = Service::create(['name' => 'Group Capacity Service', 'category' => 'Spa', 'price' => 500, 'is_active' => true]);
    $date = now()->addDay()->toDateString();

    Appointment::create([
        'full_name' => 'Existing Group',
        'contact_number' => '09170000111',
        'service_id' => $service->id,
        'party_size' => 8,
        'date' => $date,
        'time' => '09:00',
        'status' => 'confirmed',
        'booking_type' => 'online',
    ]);

    $this->post(route('appointments.store'), [
        'full_name' => 'New Group',
        'contact_number' => '09170000222',
        'participants' => [
            ['name' => 'New Group', 'service_ids' => [$service->id]],
            ['name' => 'Guest Two', 'service_ids' => [$service->id]],
            ['name' => 'Guest Three', 'service_ids' => [$service->id]],
        ],
        'date' => $date,
        'time' => '10:00',
    ])->assertSessionHasErrors('date');
});
