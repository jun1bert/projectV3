<?php

use App\Models\Appointment;
use App\Models\AppointmentServiceAssignment;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function systemUser(string $role): User
{
    return User::factory()->create([
        'role' => $role,
    ]);
}

function systemService(array $attributes = []): Service
{
    return Service::create(array_merge([
        'name' => 'Swedish Massage',
        'price' => 1000,
        'duration' => 60,
        'description' => 'Relaxing service',
        'is_active' => true,
        'requires_consent' => false,
    ], $attributes));
}

function systemAssignService(Appointment $appointment, $participant, Service $service, User $staff): void
{
    AppointmentServiceAssignment::updateOrCreate([
        'appointment_participant_id' => $participant->id,
        'service_id' => $service->id,
        'user_id' => $staff->id,
    ]);

    $appointment->assignedStaffMembers()->syncWithoutDetaching([$staff->id]);
}

it('deletes a service while preserving its appointment history', function () {
    $service = systemService();
    $admin = systemUser('admin');
    $appointment = Appointment::create([
        'full_name' => 'Historical Client',
        'contact_number' => '09170000000',
        'service_id' => $service->id,
        'date' => now()->addDay()->toDateString(),
        'time' => '09:00',
        'status' => 'completed',
        'booking_type' => 'online',
    ]);

    $this->actingAs($admin)
        ->delete(route('services.destroy', $service->id))
        ->assertRedirect()
        ->assertSessionHas('success', 'Service deleted.');

    $this->assertSoftDeleted('services', ['id' => $service->id]);
    $this->assertDatabaseHas('appointments', ['id' => $appointment->id]);
    expect($appointment->fresh()->service?->id)->toBe($service->id);
});

it('lets reception remove an accidentally added client service line', function () {
    $reception = systemUser('reception');
    $staff = systemUser('staff');
    $massage = systemService(['name' => 'Massage', 'price' => 1000]);
    $facial = systemService(['name' => 'Facial', 'price' => 800]);
    $appointment = Appointment::create([
        'full_name' => 'Accidental Service',
        'contact_number' => '09170000001',
        'service_id' => $massage->id,
        'price_at_booking' => 1800,
        'date' => now()->toDateString(),
        'time' => '09:00',
        'status' => 'completed',
        'booking_type' => 'walk-in',
    ]);
    $appointment->services()->sync([
        $massage->id => ['price_at_booking' => 1000],
        $facial->id => ['price_at_booking' => 800],
    ]);
    $participant = $appointment->participants()->create(['name' => 'Accidental Service', 'position' => 1]);
    $participant->services()->sync([
        $massage->id => ['price_at_booking' => 1000, 'status' => 'completed', 'completed_at' => now()],
        $facial->id => ['price_at_booking' => 800, 'status' => 'scheduled'],
    ]);
    systemAssignService($appointment, $participant, $facial, $staff);

    $this->actingAs($reception)
        ->deleteJson(route('appointments.services.destroy', [$appointment, $participant, $facial]))
        ->assertOk()
        ->assertJson(['success' => true]);

    expect($participant->fresh()->services->pluck('id')->all())->toBe([$massage->id])
        ->and($appointment->fresh(['participants.services'])->services_total)->toBe(1000.0);
    $this->assertDatabaseMissing('appointment_service_assignments', [
        'appointment_participant_id' => $participant->id,
        'service_id' => $facial->id,
    ]);
});

it('prevents reception from removing a completed client service line', function () {
    $reception = systemUser('reception');
    $massage = systemService(['name' => 'Completed Massage', 'price' => 1000]);
    $facial = systemService(['name' => 'Completed Facial', 'price' => 800]);
    $appointment = Appointment::create([
        'full_name' => 'Completed Service Client',
        'contact_number' => '09170000011',
        'service_id' => $massage->id,
        'price_at_booking' => 1800,
        'date' => now()->toDateString(),
        'time' => '09:00',
        'status' => 'completed',
        'booking_type' => 'walk-in',
    ]);
    $appointment->services()->sync([
        $massage->id => ['price_at_booking' => 1000],
        $facial->id => ['price_at_booking' => 800],
    ]);
    $participant = $appointment->participants()->create(['name' => 'Completed Service Client', 'position' => 1]);
    $participant->services()->sync([
        $massage->id => ['price_at_booking' => 1000, 'status' => 'completed', 'completed_at' => now()],
        $facial->id => ['price_at_booking' => 800, 'status' => 'completed', 'completed_at' => now()],
    ]);

    $this->actingAs($reception)
        ->deleteJson(route('appointments.services.destroy', [$appointment, $participant, $facial]))
        ->assertUnprocessable();

    expect($participant->fresh()->services->pluck('id')->sort()->values()->all())->toBe([$massage->id, $facial->id]);
});

it('allows reception to start a not completed service after staff assignment', function () {
    $reception = systemUser('reception');
    $staff = systemUser('staff');
    $service = systemService(['name' => 'Restartable Service']);
    $appointment = Appointment::create([
        'full_name' => 'Restart Client',
        'contact_number' => '09170000012',
        'service_id' => $service->id,
        'price_at_booking' => 1000,
        'date' => now()->toDateString(),
        'time' => '09:00',
        'status' => 'confirmed',
        'booking_type' => 'walk-in',
    ]);
    $appointment->services()->sync([$service->id => ['price_at_booking' => 1000]]);
    $participant = $appointment->participants()->create(['name' => 'Restart Client', 'position' => 1]);
    $participant->services()->sync([$service->id => ['price_at_booking' => 1000, 'status' => 'not_completed']]);
    systemAssignService($appointment, $participant, $service, $staff);

    $this->actingAs($reception)
        ->patchJson(route('appointments.services.status', [$appointment, $participant, $service]), [
            'status' => 'in_progress',
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    expect(\App\Models\AppointmentParticipantService::where('appointment_participant_id', $participant->id)
        ->where('service_id', $service->id)
        ->value('status'))->toBe('in_progress');
});

it('lets reception cancel an appointment when the client no longer wants service', function () {
    $reception = systemUser('reception');
    $staff = systemUser('staff');
    $service = systemService(['name' => 'Cancelled Massage', 'price' => 1000]);
    $appointment = Appointment::create([
        'full_name' => 'Cancel Client',
        'contact_number' => '09170000005',
        'service_id' => $service->id,
        'price_at_booking' => 1000,
        'date' => now()->addDay()->toDateString(),
        'time' => '09:00',
        'status' => 'confirmed',
        'booking_type' => 'walk-in',
    ]);
    $appointment->services()->sync([$service->id => ['price_at_booking' => 1000]]);
    $participant = $appointment->participants()->create(['name' => 'Cancel Client', 'position' => 1]);
    $participant->services()->sync([$service->id => ['price_at_booking' => 1000, 'status' => 'scheduled']]);
    systemAssignService($appointment, $participant, $service, $staff);

    $this->actingAs($reception)
        ->postJson(route('appointments.updateStatus', $appointment->id), [
            'status' => 'cancelled',
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    expect($appointment->fresh()->status)->toBe('cancelled');
    $this->assertDatabaseMissing('appointment_service_assignments', [
        'appointment_participant_id' => $participant->id,
        'service_id' => $service->id,
    ]);
});

it('cancels the appointment when reception removes its only service line', function () {
    $reception = systemUser('reception');
    $service = systemService(['name' => 'Only Service', 'price' => 1000]);
    $appointment = Appointment::create([
        'full_name' => 'Only Service Client',
        'contact_number' => '09170000006',
        'service_id' => $service->id,
        'price_at_booking' => 1000,
        'date' => now()->addDay()->toDateString(),
        'time' => '09:00',
        'status' => 'confirmed',
        'booking_type' => 'walk-in',
    ]);
    $appointment->services()->sync([$service->id => ['price_at_booking' => 1000]]);
    $participant = $appointment->participants()->create(['name' => 'Only Service Client', 'position' => 1]);
    $participant->services()->sync([$service->id => ['price_at_booking' => 1000, 'status' => 'scheduled']]);

    $this->actingAs($reception)
        ->deleteJson(route('appointments.services.destroy', [$appointment, $participant, $service]))
        ->assertOk()
        ->assertJson([
            'success' => true,
            'appointment_status' => 'cancelled',
        ]);

    expect($appointment->fresh()->status)->toBe('cancelled')
        ->and($participant->fresh()->services->pluck('id')->all())->toBe([$service->id]);
});

it('lets reception add another service to an existing appointment before payment', function () {
    $reception = systemUser('reception');
    $massage = systemService(['name' => 'Original Massage', 'price' => 1000]);
    $facial = systemService(['name' => 'Additional Facial', 'price' => 800]);
    $appointment = Appointment::create([
        'full_name' => 'Additional Client',
        'contact_number' => '09170000003',
        'service_id' => $massage->id,
        'price_at_booking' => 1000,
        'date' => now()->addDay()->toDateString(),
        'time' => '09:00',
        'status' => 'confirmed',
        'booking_type' => 'walk-in',
    ]);
    $appointment->services()->sync([$massage->id => ['price_at_booking' => 1000]]);
    $participant = $appointment->participants()->create(['name' => 'Additional Client', 'position' => 1]);
    $participant->services()->sync([$massage->id => ['price_at_booking' => 1000, 'status' => 'scheduled']]);

    $this->actingAs($reception)
        ->putJson(route('appointments.update', $appointment->id), [
            'full_name' => 'Additional Client',
            'contact_number' => '09170000003',
            'email' => null,
            'party_size' => 1,
            'service_ids' => [$massage->id, $facial->id],
            'participants' => [
                ['name' => 'Additional Client', 'service_ids' => [$massage->id, $facial->id]],
            ],
            'date' => now()->addDay()->toDateString(),
            'time' => '09:00',
            'notes' => null,
            'status' => 'confirmed',
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    $updatedParticipant = $appointment->fresh()->participants()->where('position', 1)->firstOrFail();

    expect($updatedParticipant->services->pluck('id')->sort()->values()->all())->toBe([$massage->id, $facial->id])
        ->and($appointment->fresh(['participants.services'])->services_total)->toBe(1800.0)
        ->and($updatedParticipant->services->firstWhere('id', $facial->id)->pivot->status)->toBe('scheduled');
});

it('preserves existing service progress when a client adds another service during the visit', function () {
    $reception = systemUser('reception');
    $massage = systemService(['name' => 'Started Massage', 'price' => 1000]);
    $facial = systemService(['name' => 'Walk-in Add Facial', 'price' => 800]);
    $appointment = Appointment::create([
        'full_name' => 'During Visit Client',
        'contact_number' => '09170000004',
        'service_id' => $massage->id,
        'price_at_booking' => 1000,
        'date' => now()->toDateString(),
        'time' => '09:00',
        'status' => 'in_progress',
        'booking_type' => 'walk-in',
    ]);
    $appointment->services()->sync([$massage->id => ['price_at_booking' => 1000]]);
    $participant = $appointment->participants()->create(['name' => 'During Visit Client', 'position' => 1]);
    $participant->services()->sync([$massage->id => ['price_at_booking' => 1000, 'status' => 'completed', 'completed_at' => now()]]);

    $this->actingAs($reception)
        ->putJson(route('appointments.update', $appointment->id), [
            'full_name' => 'During Visit Client',
            'contact_number' => '09170000004',
            'email' => null,
            'party_size' => 1,
            'service_ids' => [$massage->id, $facial->id],
            'participants' => [
                ['name' => 'During Visit Client', 'service_ids' => [$massage->id, $facial->id]],
            ],
            'date' => now()->toDateString(),
            'time' => '09:00',
            'notes' => null,
            'status' => 'in_progress',
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    $services = $participant->fresh()->services;
    expect($services->firstWhere('id', $massage->id)->pivot->status)->toBe('completed')
        ->and($services->firstWhere('id', $facial->id)->pivot->status)->toBe('scheduled')
        ->and($appointment->fresh(['participants.services'])->services_total)->toBe(1800.0);
});

it('lets reception add a forgotten service after a completed appointment was paid', function () {
    $reception = systemUser('reception');
    $staff = systemUser('staff');
    $massage = systemService(['name' => 'Paid Massage', 'price' => 1000]);
    $facial = systemService(['name' => 'Forgotten Facial', 'price' => 800]);
    $appointment = Appointment::create([
        'full_name' => 'Paid Client',
        'contact_number' => '09170000002',
        'service_id' => $massage->id,
        'price_at_booking' => 1000,
        'date' => now()->toDateString(),
        'time' => '09:00',
        'status' => 'completed',
        'booking_type' => 'walk-in',
    ]);
    $appointment->services()->sync([$massage->id => ['price_at_booking' => 1000]]);
    $participant = $appointment->participants()->create(['name' => 'Paid Client', 'position' => 1]);
    $participant->services()->sync([$massage->id => ['price_at_booking' => 1000, 'status' => 'completed', 'completed_at' => now()]]);
    Invoice::create([
        'appointment_id' => $appointment->id,
        'service_total' => 1000,
        'discount_amount' => 0,
        'grand_total' => 1000,
        'amount_paid' => 1000,
        'payment_method' => 'cash',
        'status' => 'paid',
    ]);

    $this->actingAs($reception)
        ->putJson(route('appointments.update', $appointment->id), [
            'full_name' => 'Paid Client',
            'contact_number' => '09170000002',
            'email' => null,
            'party_size' => 1,
            'service_ids' => [$massage->id, $facial->id],
            'participants' => [
                ['name' => 'Paid Client', 'service_ids' => [$massage->id, $facial->id]],
            ],
            'date' => now()->toDateString(),
            'time' => '09:00',
            'notes' => null,
            'status' => 'completed',
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    $invoice = $appointment->fresh()->invoice;
    expect($participant->fresh()->services->pluck('id')->sort()->values()->all())->toBe([$massage->id, $facial->id])
        ->and($participant->fresh()->services->firstWhere('id', $facial->id)->pivot->status)->toBe('scheduled')
        ->and($appointment->fresh()->status)->toBe('confirmed')
        ->and($invoice->service_total)->toBe('1800.00')
        ->and($invoice->grand_total)->toBe('1800.00')
        ->and($invoice->amount_paid)->toBe('1000.00')
        ->and($invoice->status)->toBe('partially_paid');

    systemAssignService($appointment->fresh(), $participant->fresh(), $facial, $staff);

    $this->actingAs($reception)
        ->patchJson(route('appointments.services.status', [$appointment->fresh(), $participant->fresh(), $facial]), [
            'status' => 'in_progress',
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    expect(\App\Models\AppointmentParticipantService::where('appointment_participant_id', $participant->id)
        ->where('service_id', $facial->id)
        ->value('status'))->toBe('in_progress');
});

it('creates a categorized service without a fixed duration', function () {
    $admin = systemUser('admin');

    $this->actingAs($admin)->post(route('services.store'), [
        'name' => 'Custom Nail Art',
        'category' => 'Nails',
        'price' => 500,
        'duration' => '',
        'session_count' => 1,
    ])->assertRedirect()->assertSessionHas('success', 'Service created.');

    $service = Service::where('name', 'Custom Nail Art')->firstOrFail();

    expect($service->category)->toBe('Nails')
        ->and($service->duration)->toBeNull();
});

it('flags consultation-priced programs for manual payment pricing', function () {
    expect(\App\Support\ServicePricing::usesManualPrice('Weight Loss Program'))->toBeTrue()
        ->and(\App\Support\ServicePricing::usesManualPrice('Mesoheal'))->toBeTrue()
        ->and(\App\Support\ServicePricing::usesManualPrice('PDRN Exosomes'))->toBeTrue();
});

it('allows an online client booking to be confirmed by reception', function () {
    $service = systemService();
    $reception = systemUser('reception');

    $this->post(route('appointments.store'), [
        'full_name' => 'Client Online',
        'contact_number' => '09171234567',
        'email' => 'client@example.com',
        'service_id' => $service->id,
        'date' => now()->addDay()->toDateString(),
        'time' => '09:00',
        'notes' => 'Online test booking',
    ])->assertRedirect('/?booking=success#book');

    $appointment = Appointment::first();

    expect($appointment)
        ->not->toBeNull()
        ->and($appointment->status)->toBe('pending')
        ->and($appointment->booking_type)->toBe('online');

    $this->actingAs($reception)
        ->postJson(route('appointments.updateStatus', $appointment->id), [
            'status' => 'confirmed',
            'assigned_staff_ids' => [],
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    expect($appointment->fresh()->status)->toBe('confirmed');
});

it('sends customers to a private booking portal instead of the overview', function () {
    $service = systemService();
    $otherService = systemService(['name' => 'Other Customer Service']);
    $customer = systemUser('customer');
    $client = Client::create([
        'user_id' => $customer->id,
        'full_name' => $customer->name,
        'contact_number' => '09178880000',
        'email' => $customer->email,
    ]);

    Appointment::create([
        'full_name' => $customer->name,
        'contact_number' => $client->contact_number,
        'client_id' => $client->id,
        'service_id' => $service->id,
        'price_at_booking' => $service->price,
        'date' => now()->addDay()->toDateString(),
        'time' => '09:00',
        'status' => 'pending',
        'booking_type' => 'online',
    ]);

    Appointment::create([
        'full_name' => 'Another Customer',
        'contact_number' => '09179990000',
        'service_id' => $otherService->id,
        'price_at_booking' => $otherService->price,
        'date' => now()->addDay()->toDateString(),
        'time' => '10:00',
        'status' => 'pending',
        'booking_type' => 'online',
    ]);

    $this->actingAs($customer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Upcoming Appointments')
        ->assertSee($service->name)
        ->assertDontSee('Another Customer');

    $this->actingAs($customer)
        ->get(route('customer.bookings.index'))
        ->assertOk()
        ->assertSee($service->name)
        ->assertDontSee('Another Customer');
});

it('shows staff their assigned dashboard with calendar and service deck', function () {
    $staff = systemUser('staff');
    $service = systemService(['name' => 'Staff Facial', 'category' => 'Skin']);
    $otherService = systemService(['name' => 'Reference Massage', 'category' => 'Massage']);
    $appointment = Appointment::create([
        'full_name' => 'Assigned Client',
        'contact_number' => '09175550001',
        'service_id' => $service->id,
        'price_at_booking' => $service->price,
        'date' => now()->toDateString(),
        'time' => '10:00',
        'status' => 'confirmed',
        'booking_type' => 'online',
    ]);
    $appointment->services()->sync([$service->id => ['price_at_booking' => $service->price]]);
    $participant = $appointment->participants()->create(['name' => 'Assigned Client', 'position' => 1]);
    $participant->services()->sync([$service->id => ['price_at_booking' => $service->price]]);
    AppointmentServiceAssignment::create([
        'appointment_participant_id' => $participant->id,
        'service_id' => $service->id,
        'user_id' => $staff->id,
    ]);

    $this->actingAs($staff)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Staff Dashboard')
        ->assertSee('Assigned Client')
        ->assertSee('Staff Facial')
        ->assertSee('Calendar')
        ->assertDontSee('Service Deck')
        ->assertDontSee('Reference Massage');
});

it('renders a customer treatment plan with scheduled package sessions', function () {
    $service = systemService(['name' => 'Customer Package', 'session_count' => 3]);
    $customer = systemUser('customer');
    $client = Client::create(['user_id' => $customer->id, 'full_name' => $customer->name, 'contact_number' => '09175554444', 'email' => $customer->email]);
    $package = \App\Models\ServicePackage::create(['client_id' => $client->id, 'service_id' => $service->id, 'total_sessions' => 3, 'used_sessions' => 1, 'total_price' => 2400, 'status' => 'active']);
    Appointment::create(['full_name' => $customer->name, 'contact_number' => $client->contact_number, 'client_id' => $client->id, 'service_id' => $service->id, 'service_package_id' => $package->id, 'price_at_booking' => 2400, 'date' => now()->addDay()->toDateString(), 'time' => '10:00', 'status' => 'confirmed', 'booking_type' => 'online']);

    $this->actingAs($customer)->get(route('customer.bookings.index'))
        ->assertOk()->assertSee('My Treatment Plans')->assertSee('Customer Package');
});

it('keeps clients with the same name but different contact numbers separate', function () {
    $service = systemService();

    foreach ([['09170000001', '09:00'], ['09170000002', '09:30']] as [$contact, $time]) {
        $this->post(route('appointments.store'), [
            'full_name' => 'Same Name',
            'contact_number' => $contact,
            'email' => null,
            'service_id' => $service->id,
            'date' => now()->addDay()->toDateString(),
            'time' => $time,
        ])->assertRedirect('/?booking=success#book');
    }

    expect(Appointment::where('full_name', 'Same Name')->pluck('client_id')->unique()->count())->toBe(2);
});

it('keeps different clients who share a contact number separate', function () {
    $service = systemService();

    foreach ([['First Family Member', '09:00'], ['Second Family Member', '09:30']] as [$name, $time]) {
        $this->post(route('appointments.store'), [
            'full_name' => $name,
            'contact_number' => '09170000003',
            'email' => null,
            'service_id' => $service->id,
            'date' => now()->addDay()->toDateString(),
            'time' => $time,
        ])->assertRedirect('/?booking=success#book');
    }

    expect(Appointment::where('contact_number', '09170000003')->pluck('client_id')->unique()->count())->toBe(2);
});

it('opens the appointment list without staff service specialization relationships', function () {
    $service = systemService();
    $reception = systemUser('reception');

    Appointment::create([
        'full_name' => 'Calendar Client',
        'contact_number' => '09172223333',
        'email' => 'calendar@example.com',
        'service_id' => $service->id,
        'date' => now()->toDateString(),
        'time' => '09:00',
        'status' => 'confirmed',
        'booking_type' => 'online',
    ]);

    $this->actingAs($reception)
        ->get(route('appointments.index'))
        ->assertOk()
        ->assertSee('Calendar Client');
});

it('allows reception to assign multiple staff members to a confirmed appointment', function () {
    $service = systemService();
    $reception = systemUser('reception');
    $staff = systemUser('staff');
    $secondStaff = systemUser('staff');

    $appointment = Appointment::create([
        'full_name' => 'Assign Client',
        'contact_number' => '09173334444',
        'email' => 'assign@example.com',
        'service_id' => $service->id,
        'date' => now()->addDay()->toDateString(),
        'time' => '10:00',
        'status' => 'confirmed',
        'booking_type' => 'online',
    ]);

    $this->actingAs($reception)
        ->postJson(route('appointments.updateStatus', $appointment->id), [
            'status' => 'confirmed',
            'assigned_staff_ids' => [$staff->id, $secondStaff->id],
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    expect($appointment->fresh()->assignedStaffMembers()->pluck('users.id')->all())
        ->toEqualCanonicalizing([$staff->id, $secondStaff->id]);
});

it('records different staff for each client service in a group appointment', function () {
    $reception = systemUser('reception');
    $firstStaff = systemUser('staff');
    $secondStaff = systemUser('staff');
    $firstService = systemService(['name' => 'Facial']);
    $secondService = systemService(['name' => 'Massage']);
    $appointment = Appointment::create([
        'full_name' => 'Group Client',
        'contact_number' => '09175550123',
        'email' => 'group@example.com',
        'party_size' => 2,
        'service_id' => $firstService->id,
        'price_at_booking' => $firstService->price + $secondService->price,
        'date' => now()->addDay()->toDateString(),
        'time' => '10:00',
        'status' => 'confirmed',
        'booking_type' => 'online',
    ]);
    $appointment->services()->sync([
        $firstService->id => ['price_at_booking' => $firstService->price],
        $secondService->id => ['price_at_booking' => $secondService->price],
    ]);
    foreach ([1, 2] as $position) {
        $participant = $appointment->participants()->create(['name' => "Client {$position}", 'position' => $position]);
        $participant->services()->sync([
            $firstService->id => ['price_at_booking' => $firstService->price],
            $secondService->id => ['price_at_booking' => $secondService->price],
        ]);
    }

    $payload = [
        'full_name' => $appointment->full_name,
        'contact_number' => $appointment->contact_number,
        'email' => $appointment->email,
        'party_size' => 2,
        'service_ids' => [$firstService->id, $secondService->id],
        'participants' => [
            ['name' => 'Client 1', 'service_ids' => [$firstService->id, $secondService->id]],
            ['name' => 'Client 2', 'service_ids' => [$firstService->id, $secondService->id]],
        ],
        'date' => $appointment->date,
        'time' => substr((string) $appointment->time, 0, 5),
        'status' => 'confirmed',
        'service_assignments' => [
            1 => [$firstService->id => [$firstStaff->id], $secondService->id => [$secondStaff->id]],
            2 => [$firstService->id => [$secondStaff->id], $secondService->id => []],
        ],
    ];

    $this->actingAs($reception)->putJson(route('appointments.update', $appointment), $payload)->assertOk();

    $appointment->refresh()->load('participants.serviceAssignments');
    $clientOne = $appointment->participants->firstWhere('position', 1);
    $clientTwo = $appointment->participants->firstWhere('position', 2);
    expect($clientOne->serviceAssignments->where('service_id', $firstService->id)->pluck('user_id')->all())->toBe([$firstStaff->id])
        ->and($clientOne->serviceAssignments->where('service_id', $secondService->id)->pluck('user_id')->all())->toBe([$secondStaff->id])
        ->and($clientTwo->serviceAssignments->where('service_id', $firstService->id)->pluck('user_id')->all())->toBe([$secondStaff->id])
        ->and($clientTwo->serviceAssignments->where('service_id', $secondService->id))->toBeEmpty()
        ->and($appointment->assignedStaffMembers()->pluck('users.id')->all())
        ->toEqualCanonicalizing([$firstStaff->id, $secondStaff->id]);
});

it('tracks each service result and reschedules only unfinished services', function () {
    $reception = systemUser('reception');
    $staff = systemUser('staff');
    $service = systemService(['name' => 'Service Result Test']);
    $appointment = Appointment::create([
        'full_name' => 'Result Client',
        'contact_number' => '09176660123',
        'party_size' => 1,
        'service_id' => $service->id,
        'price_at_booking' => $service->price,
        'date' => now()->addDay()->toDateString(),
        'time' => '10:00',
        'status' => 'confirmed',
        'booking_type' => 'online',
    ]);
    $appointment->services()->sync([$service->id => ['price_at_booking' => $service->price]]);
    $participant = $appointment->participants()->create(['name' => 'Result Client', 'position' => 1]);
    $participant->services()->sync([$service->id => ['price_at_booking' => $service->price]]);

    $route = route('appointments.services.status', [$appointment, $participant->id, $service->id]);
    $this->actingAs($reception)->patchJson($route, ['status' => 'not_completed'])->assertOk();
    expect($appointment->fresh()->status)->toBe('confirmed');

    $newDate = now()->addDays(3)->toDateString();
    $response = $this->actingAs($reception)->patchJson($route, [
        'status' => 'scheduled',
        'scheduled_date' => $newDate,
        'scheduled_time' => '14:30',
        'notes' => 'Client requested another date.',
    ])->assertOk();

    $line = \App\Models\AppointmentParticipantService::where('appointment_participant_id', $participant->id)
        ->where('service_id', $service->id)->firstOrFail();
    expect($line->status)->toBe('rescheduled')
        ->and($line->scheduled_date->toDateString())->toBe($newDate)
        ->and($line->reschedule_count)->toBe(1);

    $newAppointment = Appointment::with('participants.services')->findOrFail($response->json('new_appointment_id'));
    $newParticipant = $newAppointment->participants->first();
    systemAssignService($newAppointment, $newParticipant, $service, $staff);
    $this->actingAs($reception)->patchJson(route('appointments.services.status', [
        $newAppointment, $newParticipant->id, $service->id,
    ]), ['status' => 'completed'])->assertOk();
    expect($appointment->fresh()->status)->toBe('rescheduled')
        ->and($newAppointment->fresh()->status)->toBe('completed');
    $this->assertDatabaseCount('appointment_service_status_logs', 3);
});

it('saves one service staff assignment from the compact editor', function () {
    $reception = systemUser('reception');
    $staff = systemUser('staff');
    $service = systemService(['name' => 'Compact Assignment']);
    $appointment = Appointment::create([
        'full_name' => 'Assignment Client', 'contact_number' => '09170001111',
        'service_id' => $service->id, 'date' => now()->toDateString(),
        'time' => '10:00', 'status' => 'confirmed',
    ]);
    $appointment->services()->sync([$service->id => ['price_at_booking' => $service->price]]);
    $participant = $appointment->participants()->create(['name' => 'Assignment Client', 'position' => 1]);
    $participant->services()->sync([$service->id => ['price_at_booking' => $service->price]]);

    $this->actingAs($reception)->patchJson(route('appointments.services.assignment', [
        $appointment, $participant->id, $service->id,
    ]), ['staff_ids' => [$staff->id]])->assertOk()->assertJson(['success' => true]);

    expect($participant->serviceAssignments()->pluck('user_id')->all())->toBe([$staff->id])
        ->and($appointment->assignedStaffMembers()->pluck('users.id')->all())->toBe([$staff->id]);
});

it('allows one staff member to be assigned to overlapping client services', function () {
    $reception = systemUser('reception');
    $staff = systemUser('staff');
    $service = systemService(['name' => 'Concurrent Assignment']);
    $appointments = collect(['First Client', 'Second Client'])->map(function ($name, $index) use ($service) {
        $appointment = Appointment::create([
            'full_name' => $name, 'contact_number' => '0917000444'.$index,
            'service_id' => $service->id, 'date' => now()->toDateString(),
            'time' => '10:00', 'status' => 'confirmed',
        ]);
        $appointment->services()->sync([$service->id => ['price_at_booking' => $service->price]]);
        $participant = $appointment->participants()->create(['name' => $name, 'position' => 1]);
        $participant->services()->sync([$service->id => ['price_at_booking' => $service->price]]);

        return [$appointment, $participant];
    });

    foreach ($appointments as [$appointment, $participant]) {
        $this->actingAs($reception)->patchJson(route('appointments.services.assignment', [
            $appointment, $participant->id, $service->id,
        ]), ['staff_ids' => [$staff->id]])->assertOk();
    }

    expect($staff->assignedAppointments()->count())->toBe(2);
});

it('reschedules a scheduled service in one request', function () {
    $reception = systemUser('reception');
    $staff = systemUser('staff');
    $service = systemService(['name' => 'Direct Reschedule']);
    $appointment = Appointment::create([
        'full_name' => 'Reschedule Client', 'contact_number' => '09170002222',
        'service_id' => $service->id, 'date' => now()->toDateString(),
        'time' => '10:00', 'status' => 'confirmed',
    ]);
    $appointment->services()->sync([$service->id => ['price_at_booking' => $service->price]]);
    $participant = $appointment->participants()->create(['name' => 'Reschedule Client', 'position' => 1]);
    $participant->services()->sync([$service->id => ['price_at_booking' => $service->price]]);
    \App\Models\AppointmentServiceAssignment::create([
        'appointment_participant_id' => $participant->id, 'service_id' => $service->id, 'user_id' => $staff->id,
    ]);
    $appointment->assignedStaffMembers()->sync([$staff->id]);
    $newDate = now()->addDays(2)->toDateString();
    $statusRoute = route('appointments.services.status', [$appointment, $participant->id, $service->id]);

    $this->actingAs($reception)->patchJson($statusRoute, ['status' => 'in_progress'])
        ->assertOk()->assertJson(['success' => true]);
    expect(\App\Models\AppointmentParticipantService::where('appointment_participant_id', $participant->id)->value('status'))
        ->toBe('in_progress')
        ->and($appointment->fresh()->status)->toBe('in_progress');

    $response = $this->actingAs($reception)->patchJson($statusRoute, [
        'status' => 'scheduled', 'scheduled_date' => $newDate, 'scheduled_time' => '13:30'])
        ->assertOk()->assertJson(['success' => true]);

    $line = \App\Models\AppointmentParticipantService::where('appointment_participant_id', $participant->id)->firstOrFail();
    $newAppointment = Appointment::findOrFail($response->json('new_appointment_id'));
    expect($line->status)->toBe('rescheduled')
        ->and($line->rescheduled_to_appointment_id)->toBe($newAppointment->id)
        ->and($line->scheduled_date->toDateString())->toBe($newDate)
        ->and(substr((string) $line->scheduled_time, 0, 5))->toBe('13:30')
        ->and($line->reschedule_count)->toBe(1)
        ->and($newAppointment->date)->toBe($newDate)
        ->and(substr((string) $newAppointment->time, 0, 5))->toBe('13:30')
        ->and($newAppointment->status)->toBe('confirmed')
        ->and($participant->serviceAssignments()->count())->toBe(0)
        ->and($newAppointment->booking_type)->toBe('rescheduled')
        ->and($newAppointment->assignedStaffMembers()->pluck('users.id')->all())->toBe([]);
});

it('requires staff assignment before starting a service', function () {
    $reception = systemUser('reception');
    $service = systemService(['name' => 'Needs Assigned Staff']);
    $appointment = Appointment::create([
        'full_name' => 'No Staff Client',
        'contact_number' => '09170004444',
        'service_id' => $service->id,
        'date' => now()->toDateString(),
        'time' => '11:00',
        'status' => 'confirmed',
    ]);
    $appointment->services()->sync([$service->id => ['price_at_booking' => $service->price]]);
    $participant = $appointment->participants()->create(['name' => 'No Staff Client', 'position' => 1]);
    $participant->services()->sync([$service->id => ['price_at_booking' => $service->price]]);

    $this->actingAs($reception)->patchJson(route('appointments.services.status', [
        $appointment, $participant->id, $service->id,
    ]), ['status' => 'in_progress'])
        ->assertStatus(422)
        ->assertJson(['success' => false]);

    expect(\App\Models\AppointmentParticipantService::where('appointment_participant_id', $participant->id)
        ->where('service_id', $service->id)
        ->value('status'))->toBe('scheduled');
});

it('bills completed services separately from a newly rescheduled appointment', function () {
    $reception = systemUser('reception');
    $staff = systemUser('staff');
    $finishedService = systemService(['name' => 'Finished Service', 'price' => 400]);
    $movedService = systemService(['name' => 'Moved Service', 'price' => 600]);
    $appointment = Appointment::create([
        'full_name' => 'Split Service Client', 'contact_number' => '09170003333',
        'service_id' => $finishedService->id, 'date' => now()->toDateString(),
        'time' => '10:00', 'status' => 'confirmed', 'price_at_booking' => 1000,
    ]);
    $appointment->services()->sync([
        $finishedService->id => ['price_at_booking' => 400], $movedService->id => ['price_at_booking' => 600],
    ]);
    $participant = $appointment->participants()->create(['name' => 'Split Service Client', 'position' => 1]);
    $participant->services()->sync([
        $finishedService->id => ['price_at_booking' => 400], $movedService->id => ['price_at_booking' => 600],
    ]);
    systemAssignService($appointment, $participant, $finishedService, $staff);

    $this->actingAs($reception)->patchJson(route('appointments.services.status', [
        $appointment, $participant->id, $finishedService->id,
    ]), ['status' => 'in_progress'])->assertOk();
    $response = $this->actingAs($reception)->patchJson(route('appointments.services.status', [
        $appointment, $participant->id, $movedService->id,
    ]), ['status' => 'scheduled', 'scheduled_date' => now()->addDay()->toDateString(), 'scheduled_time' => '11:00'])
        ->assertOk();

    $newAppointment = Appointment::findOrFail($response->json('new_appointment_id'));
    expect($appointment->fresh()->status)->toBe('in_progress')
        ->and(\App\Models\AppointmentParticipantService::where('appointment_participant_id', $participant->id)->where('service_id', $finishedService->id)->value('status'))->toBe('in_progress');

    $this->actingAs($reception)->patchJson(route('appointments.services.status', [
        $appointment, $participant->id, $finishedService->id,
    ]), ['status' => 'completed'])->assertOk();

    expect($appointment->fresh()->status)->toBe('completed')
        ->and($appointment->fresh('participants.services')->services_total)->toBe(400.0)
        ->and($newAppointment->fresh('participants.services')->services_total)->toBe(600.0);
});

it('prevents staff from viewing or charging appointments assigned to someone else', function () {
    $service = systemService();
    $staff = systemUser('staff');
    $assignedStaff = systemUser('staff');
    $appointment = Appointment::create([
        'full_name' => 'Private Client',
        'contact_number' => '09175550000',
        'service_id' => $service->id,
        'date' => now()->toDateString(),
        'time' => '14:30',
        'status' => 'completed',
    ]);
    $appointment->assignedStaffMembers()->attach($assignedStaff->id);

    $this->actingAs($staff)
        ->get(route('appointments.index'))
        ->assertOk()
        ->assertDontSee('Private Client');

    $this->actingAs($staff)
        ->postJson(route('appointments.payment.store', $appointment->id), ['method' => 'cash'])
        ->assertForbidden();
});

it('does not allow inactive services to be booked', function () {
    $service = systemService(['is_active' => false]);

    $this->post(route('appointments.store'), [
        'full_name' => 'Inactive Service Client',
        'contact_number' => '09176660000',
        'service_id' => $service->id,
        'date' => now()->addDay()->toDateString(),
        'time' => '09:00',
    ])->assertSessionHasErrors('service_id');
});

it('allows reception to create a walk-in appointment without staff assignment', function () {
    $service = systemService(['name' => 'Foot Reflexology']);
    $reception = systemUser('reception');

    $this->actingAs($reception)
        ->postJson(route('appointments.walkin.store'), [
            'full_name' => 'Walk In Client',
            'contact_number' => '09181234567',
            'email' => null,
            'service_id' => $service->id,
            'date' => now()->toDateString(),
            'time' => '10:30',
            'assigned_staff_ids' => [],
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    $appointment = Appointment::where('contact_number', '09181234567')->first();

    expect($appointment->status)
        ->toBe('confirmed')
        ->and($appointment->booking_type)->toBe('walk-in')
        ->and($appointment->assignedStaffMembers()->count())->toBe(0);
});

it('allows a walk-in client to select multiple services', function () {
    $reception = systemUser('reception');
    $firstService = systemService(['name' => 'Walk-in Service One']);
    $secondService = systemService(['name' => 'Walk-in Service Two']);

    $this->actingAs($reception)->postJson(route('appointments.walkin.store'), [
        'full_name' => 'Multi Walk-in Client',
        'contact_number' => '09170005555',
        'service_ids' => [$firstService->id, $secondService->id],
        'date' => now()->toDateString(),
        'time' => '10:30',
    ])->assertOk()->assertJson(['success' => true]);

    $appointment = Appointment::firstWhere('full_name', 'Multi Walk-in Client');
    expect($appointment->services()->pluck('services.id')->all())
        ->toEqualCanonicalizing([$firstService->id, $secondService->id]);
});

it('processes payment and displays receipt for a completed appointment', function () {
    $service = systemService(['price' => 1200]);
    $staff = systemUser('staff');

    $appointment = Appointment::create([
        'full_name' => 'Paid Client',
        'contact_number' => '09191234567',
        'email' => 'paid@example.com',
        'service_id' => $service->id,
        'date' => now()->toDateString(),
        'time' => '13:00',
        'status' => 'completed',
        'booking_type' => 'walk-in',
    ]);
    $appointment->assignedStaffMembers()->attach($staff->id);

    $this->actingAs(systemUser('reception'))
        ->postJson(route('appointments.payment.store', $appointment->id), [
            'method' => 'cash',
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    $invoice = Invoice::where('appointment_id', $appointment->id)->first();

    expect($invoice)
        ->not->toBeNull()
        ->and((float) $invoice->grand_total)->toBe(1200.0)
        ->and($appointment->fresh()->payment_status)->toBe('paid');

    $this->actingAs(systemUser('management'))
        ->get(route('invoices.receipt', $invoice->id))
        ->assertOk()
        ->assertSee('Paid Client');
});

it('adds checkout products to an invoice without inventory tracking', function () {
    $service = systemService(['price' => 1000]);
    $reception = systemUser('reception');
    $appointment = Appointment::create([
        'full_name' => 'Add-on Client',
        'contact_number' => '09175550123',
        'service_id' => $service->id,
        'price_at_booking' => 1000,
        'date' => now()->toDateString(),
        'time' => '13:00',
        'status' => 'completed',
        'booking_type' => 'walk-in',
    ]);

    $response = $this->actingAs($reception)->postJson(route('appointments.payment.store', $appointment->id), [
        'method' => 'cash',
        'payment_type' => 'full',
        'add_ons' => [
            ['name' => 'Cuticle Oil', 'quantity' => 2, 'unit_price' => 150],
        ],
    ]);

    $response->assertOk()->assertJson(['status' => 'paid']);
    $invoice = $appointment->invoice()->with('addOns')->firstOrFail();
    expect((float) $invoice->service_total)->toBe(1000.0)
        ->and((float) $invoice->grand_total)->toBe(1300.0)
        ->and((float) $invoice->amount_paid)->toBe(1300.0)
        ->and($invoice->addOns)->toHaveCount(1)
        ->and($invoice->addOns->first()->name)->toBe('Cuticle Oil')
        ->and($invoice->addOns->first()->total)->toBe(300.0);

    $this->actingAs($reception)
        ->get(route('invoices.receipt', $invoice->id))
        ->assertOk()
        ->assertSee('Cuticle Oil');
});

it('keeps the booked price when the service catalog price changes', function () {
    $service = systemService(['price' => 1000]);
    $reception = systemUser('reception');

    $this->post(route('appointments.store'), [
        'full_name' => 'Original Price Client',
        'contact_number' => '09175550000',
        'service_id' => $service->id,
        'date' => now()->addDay()->toDateString(),
        'time' => '09:00',
    ])->assertRedirect('/?booking=success#book');

    $appointment = Appointment::firstWhere('full_name', 'Original Price Client');
    $appointment->update(['status' => 'completed']);
    $service->update(['price' => 1500]);

    $this->actingAs($reception)
        ->postJson(route('appointments.payment.store', $appointment->id), ['method' => 'cash'])
        ->assertOk();

    expect((float) $appointment->fresh()->price_at_booking)->toBe(1000.0)
        ->and((float) $appointment->invoice()->first()->grand_total)->toBe(1000.0);
});

it('links package appointments and consumes sessions only when completed', function () {
    $service = systemService(['name' => 'Five Session Package', 'price' => 5000, 'session_count' => 5]);
    $reception = systemUser('reception');

    $this->post(route('appointments.store'), [
        'full_name' => 'Package Client',
        'contact_number' => '09176660000',
        'service_id' => $service->id,
        'date' => now()->addDay()->toDateString(),
        'time' => '09:00',
    ])->assertRedirect('/?booking=success#book');

    $first = Appointment::firstWhere('full_name', 'Package Client');
    $package = $first->servicePackage;

    expect($package)->not->toBeNull()
        ->and($package->total_sessions)->toBe(5)
        ->and($package->used_sessions)->toBe(0);

    $staff = systemUser('staff');
    $this->actingAs($reception)->postJson(route('appointments.updateStatus', $first->id), [
        'status' => 'confirmed',
        'assigned_staff_ids' => [$staff->id],
    ])->assertOk();
    $first->load('participants.services');
    $this->actingAs($reception)->patchJson(route('appointments.services.status', [
        $first, $first->participants->first()->id, $service->id,
    ]), ['status' => 'completed'])->assertOk();

    expect($package->fresh()->used_sessions)->toBe(1);

    $this->actingAs($reception)->postJson(route('appointments.walkin.store'), [
        'full_name' => 'Package Client',
        'contact_number' => '09176660000',
        'client_id' => $first->client_id,
        'service_id' => $service->id,
        'service_package_id' => $package->id,
        'date' => now()->addDays(2)->toDateString(),
        'time' => '10:00',
        'assigned_staff_ids' => [$staff->id],
    ])->assertOk();

    $second = Appointment::whereKeyNot($first->id)->firstWhere('full_name', 'Package Client');
    expect($second->service_package_id)->toBe($package->id)
        ->and((float) $second->price_at_booking)->toBe(0.0)
        ->and($package->fresh()->used_sessions)->toBe(1);

    $second->load('participants.services');
    systemAssignService($second, $second->participants->first(), $service, $staff);
    $this->actingAs($reception)->patchJson(route('appointments.services.status', [
        $second, $second->participants->first()->id, $service->id,
    ]), ['status' => 'completed'])->assertOk();

    $package = $package->fresh();
    expect($package->used_sessions)->toBe(2)
        ->and($package->remaining_sessions)->toBe(3);
});

it('does not count a rescheduled package appointment as a consumed or reserved session', function () {
    $service = systemService(['name' => 'Rescheduled Package', 'price' => 3000, 'session_count' => 3]);
    $client = \App\Models\Client::create([
        'full_name' => 'Rescheduled Package Client',
        'contact_number' => '09176661111',
    ]);
    $package = \App\Models\ServicePackage::create([
        'client_id' => $client->id,
        'service_id' => $service->id,
        'total_sessions' => 3,
        'used_sessions' => 0,
        'total_price' => 3000,
        'status' => 'active',
    ]);

    Appointment::create([
        'full_name' => $client->full_name,
        'contact_number' => $client->contact_number,
        'client_id' => $client->id,
        'service_id' => $service->id,
        'service_package_id' => $package->id,
        'price_at_booking' => 0,
        'date' => now()->addDay()->toDateString(),
        'time' => '09:00',
        'status' => 'rescheduled',
        'booking_type' => 'rescheduled',
    ]);

    expect($package->fresh()->used_sessions)->toBe(0)
        ->and($package->remaining_sessions)->toBe(3)
        ->and($package->available_sessions)->toBe(3);
});

it('lets reception schedule the next package session without duplicate dates or extra charges', function () {
    $service = systemService(['name' => 'Three Session Plan', 'price' => 3000, 'session_count' => 3]);
    $reception = systemUser('reception');

    $this->post(route('appointments.store'), [
        'full_name' => 'Timeline Client',
        'contact_number' => '09176661111',
        'service_id' => $service->id,
        'date' => now()->addDay()->toDateString(),
        'time' => '09:00',
    ])->assertRedirect('/?booking=success#book');

    $first = Appointment::firstWhere('full_name', 'Timeline Client');
    $package = $first->servicePackage;
    $nextDate = now()->addDays(3)->toDateString();

    $staff = systemUser('staff');
    $this->actingAs($reception)->postJson(route('appointments.updateStatus', $first->id), [
        'status' => 'confirmed',
        'assigned_staff_ids' => [$staff->id],
    ])->assertOk();
    $first->load('participants.services');
    $this->actingAs($reception)->patchJson(route('appointments.services.status', [
        $first, $first->participants->first()->id, $service->id,
    ]), ['status' => 'completed'])->assertOk();

    $this->actingAs($reception)
        ->postJson(route('service-packages.sessions.store', $package), [
            'date' => $nextDate,
            'time' => '10:30',
            'notes' => 'Second treatment visit',
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    $next = $package->appointments()->whereDate('date', $nextDate)->firstOrFail();
    expect($next->status)->toBe('confirmed')
        ->and((float) $next->price_at_booking)->toBe(0.0)
        ->and((float) $next->services()->first()->pivot->price_at_booking)->toBe(0.0)
        ->and((float) $next->participants()->first()->services()->first()->pivot->price_at_booking)->toBe(0.0);

    $next->load('participants.services');
    systemAssignService($next, $next->participants->first(), $service, $staff);
    $this->actingAs($reception)->patchJson(route('appointments.services.status', [
        $next, $next->participants->first()->id, $service->id,
    ]), ['status' => 'completed'])->assertOk();

    $this->actingAs($reception)
        ->postJson(route('service-packages.sessions.store', $package), [
            'date' => $nextDate,
            'time' => '14:00',
        ])
        ->assertUnprocessable()
        ->assertJson(['message' => 'This package already has a session scheduled on that date.']);
});

it('accepts partial payments and then the full remaining balance', function () {
    $service = systemService(['price' => 1000]);
    $reception = systemUser('reception');
    $appointment = Appointment::create([
        'full_name' => 'Installment Client',
        'contact_number' => '09177770000',
        'service_id' => $service->id,
        'price_at_booking' => 1000,
        'date' => now()->toDateString(),
        'time' => '11:00',
        'status' => 'completed',
        'booking_type' => 'walk-in',
    ]);

    $this->actingAs($reception)->postJson(route('appointments.payment.store', $appointment->id), [
        'method' => 'cash',
        'payment_type' => 'partial',
        'amount' => 400,
    ])->assertOk()->assertJson(['status' => 'partially_paid', 'balance' => 600]);

    $invoice = $appointment->invoice()->first();
    expect((float) $invoice->amount_paid)->toBe(400.0)
        ->and($invoice->payments()->count())->toBe(1);

    $this->actingAs($reception)->postJson(route('appointments.payment.store', $appointment->id), [
        'method' => 'card',
        'payment_type' => 'full',
    ])->assertOk()->assertJson(['status' => 'paid', 'balance' => 0]);

    expect((float) $invoice->fresh()->amount_paid)->toBe(1000.0)
        ->and($invoice->fresh()->payment_method)->toBe('card')
        ->and($invoice->payments()->count())->toBe(2)
        ->and($invoice->payments()->latest('id')->first()->payment_method)->toBe('card');
});

it('allows management to view reports and customer service history', function () {
    $service = systemService();
    $management = systemUser('management');

    Appointment::create([
        'full_name' => 'Report Client',
        'contact_number' => '09201234567',
        'email' => 'report@example.com',
        'service_id' => $service->id,
        'date' => now()->toDateString(),
        'time' => '15:00',
        'status' => 'completed',
        'booking_type' => 'online',
    ]);

    $this->actingAs($management)
        ->get(route('reports.index'))
        ->assertOk();

    $this->actingAs($management)
        ->get(route('reports.customer-services'))
        ->assertOk()
        ->assertSee('Report Client');

    $this->actingAs($management)
        ->get(route('reports.download', ['type' => 'summary', 'range' => 'month']))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

it('includes partial payments in report revenue and normalizes reversed custom dates', function () {
    $service = systemService(['price' => 1000]);
    $reception = systemUser('reception');
    $management = systemUser('management');
    $appointment = Appointment::create([
        'full_name' => 'Partial Report Client', 'contact_number' => '09201112222',
        'service_id' => $service->id, 'price_at_booking' => 1000,
        'date' => now()->toDateString(), 'time' => '13:00',
        'status' => 'completed', 'booking_type' => 'walk-in',
    ]);

    $this->actingAs($reception)->postJson(route('appointments.payment.store', $appointment), [
        'method' => 'cash', 'payment_type' => 'partial', 'amount' => 350,
    ])->assertOk();

    $this->actingAs($management)->get(route('reports.index', [
        'range' => 'custom', 'from' => now()->addDay()->toDateString(), 'to' => now()->subDay()->toDateString(),
    ]))->assertOk()->assertViewHas('totalRevenue', fn ($revenue) => (float) $revenue === 350.0);
});

it('counts a secondary group participant as an independent returning client', function () {
    $service = systemService(['name' => 'Group Client Service', 'price' => 600]);
    $management = systemUser('management');

    foreach (['09:00', '11:00'] as $time) {
        $appointment = Appointment::create([
            'full_name' => 'Primary Group Client',
            'contact_number' => '09201234567',
            'service_id' => $service->id,
            'party_size' => 2,
            'date' => now()->toDateString(),
            'time' => $time,
            'status' => 'completed',
            'booking_type' => 'online',
        ]);

        foreach (['Primary Group Client', 'Secondary Group Client'] as $position => $name) {
            $participant = $appointment->participants()->create([
                'name' => $name,
                'position' => $position + 1,
            ]);
            $participant->services()->attach($service->id, ['price_at_booking' => 600]);
        }
    }

    $this->actingAs($management)
        ->get(route('reports.customer-services'))
        ->assertOk()
        ->assertSee('Secondary Group Client')
        ->assertSee('Returning client')
        ->assertViewHas('customers', function ($customers) {
            $secondary = $customers->firstWhere('name', 'Secondary Group Client');

            return $secondary !== null && $secondary['visits'] === 2;
        });

    $this->actingAs($management)
        ->get(route('reports.index'))
        ->assertOk()
        ->assertViewHas('clientRows', function ($clients) {
            $secondary = $clients->firstWhere('name', 'Secondary Group Client');
            return $secondary !== null && $secondary['visits'] === 2;
        });
});

it('does not copy a client email into a sale that was booked without one', function () {
    $service = systemService();
    $management = systemUser('management');
    $client = \App\Models\Client::create([
        'full_name' => 'Shared Contact Client',
        'contact_number' => '09209999999',
        'email' => 'older@example.com',
    ]);

    Appointment::create([
        'full_name' => 'Shared Contact Client',
        'contact_number' => '09209999999',
        'email' => null,
        'client_id' => $client->id,
        'service_id' => $service->id,
        'date' => now()->toDateString(),
        'time' => '16:00',
        'status' => 'completed',
        'booking_type' => 'online',
    ]);

    $this->actingAs($management)
        ->get(route('reports.index'))
        ->assertOk()
        ->assertViewHas('salesRows', function ($salesRows) {
            $sale = $salesRows->firstWhere('contact_number', '09209999999');

            return $sale !== null && $sale->email === null;
        });
});
