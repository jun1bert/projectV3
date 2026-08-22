<?php

use App\Models\Appointment;
use App\Models\AppointmentServiceAssignment;
use App\Models\ConsentTemplate;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\ConsentFormAssignmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

uses(RefreshDatabase::class);

function comprehensiveService(array $attributes = []): Service
{
    return Service::create(array_merge([
        'name' => 'Comprehensive Test Service', 'category' => 'Test', 'price' => 750,
        'duration' => 60, 'is_active' => true, 'requires_consent' => false,
    ], $attributes));
}

function comprehensiveAppointment(Service $service, string $status = 'confirmed'): array
{
    $appointment = Appointment::create([
        'full_name' => 'Workflow Client', 'contact_number' => '09171234567',
        'service_id' => $service->id, 'price_at_booking' => $service->price,
        'date' => now()->addDay()->toDateString(), 'time' => '10:00',
        'status' => $status, 'booking_type' => 'online',
    ]);
    $appointment->services()->sync([$service->id => ['price_at_booking' => $service->price]]);
    $participant = $appointment->participants()->create(['name' => 'Workflow Client', 'position' => 1]);
    $participant->services()->sync([$service->id => ['price_at_booking' => $service->price]]);

    return [$appointment, $participant];
}

it('renders every configured consent form and keeps its registry complete', function () {
    $forms = config('consent-forms');
    expect($forms)->toHaveCount(23);

    foreach ($forms as $key => $form) {
        expect($form)->toHaveKeys(['name', 'view', 'terms'])
            ->and(trim($form['name']))->not->toBeEmpty()
            ->and(strlen($form['terms']))->toBeGreaterThan(80)
            ->and(view()->exists($form['view']))->toBeTrue();

        $html = Blade::render("@include('{$form['view']}')");
        expect($html)->toContain('data-consent-form="'.$key.'"')
            ->and($html)->toContain('name=')
            ->and($html)->not->toContain('Undefined variable');
    }
});

it('assigns every consent template to its matching service category', function () {
    foreach (config('consent-forms') as $key => $form) {
        ConsentTemplate::updateOrCreate(['form_key' => $key], [
            'name' => $form['name'], 'terms' => $form['terms'], 'is_active' => true,
        ]);
    }

    $services = collect([
        'facial-treatment' => comprehensiveService(['name' => 'Hydrating Facial']),
        'acne-scar-keloid-consent' => comprehensiveService(['name' => 'Acne Scar Treatment']),
        'body-bleaching-consent' => comprehensiveService(['name' => 'Body Bleaching']),
        'body-scrub-consent' => comprehensiveService(['name' => 'Body Scrub']),
        'botox-consent' => comprehensiveService(['name' => 'Botox']),
        'body-facial-aftercare' => comprehensiveService(['name' => 'Facial Aftercare']),
        'glutathione-treatment-consent' => comprehensiveService(['name' => 'Glutathione Treatment']),
        'head-scalp-spa-consent' => comprehensiveService(['name' => 'Head and Scalp Spa']),
        'fat-dissolving-consent' => comprehensiveService(['name' => 'Kabelline Lemon Bottle']),
        'lash-extensions-consent' => comprehensiveService(['name' => 'Lash Extension']),
        'laser-treatment-consent' => comprehensiveService(['name' => 'Laser Hair Removal']),
        'lash-lift-brow-lamination-consent' => comprehensiveService(['name' => 'Brow Lamination']),
        'massage-waiver-health-declaration' => comprehensiveService(['name' => 'Swedish Massage']),
        'nail-services-consent' => comprehensiveService(['name' => 'Classic Manicure']),
        'sauna-consent-waiver' => comprehensiveService(['name' => 'Infrared Sauna']),
        'eyebrow-shaving-consent' => comprehensiveService(['name' => 'Eyebrow Shaving']),
        'eyebrow-threading-consent' => comprehensiveService(['name' => 'Eyebrow Threading']),
        'sclerotherapy-consent' => comprehensiveService(['name' => 'Sclerotherapy']),
        'skin-booster-consent' => comprehensiveService(['name' => 'Skin Booster']),
        'stretchmark-reduction-consent' => comprehensiveService(['name' => 'Stretchmark Reduction']),
        'warts-removal-consent' => comprehensiveService(['name' => 'Warts Removal']),
        'tca-chemical-peel-consent' => comprehensiveService(['name' => 'Chemical Peel']),
        'waxing-consent' => comprehensiveService(['name' => 'Leg Waxing']),
    ]);

    $this->seed(ConsentFormAssignmentSeeder::class);

    foreach ($services as $key => $service) {
        $service->refresh();
        expect($service->requires_consent)->toBeTrue()
            ->and($service->consentTemplate?->form_key)->toBe($key);
    }
});

it('enforces the appointment management permission matrix', function () {
    [$appointment] = comprehensiveAppointment(comprehensiveService());
    $this->get(route('appointments.index'))->assertRedirect(route('login'));

    foreach (['admin', 'management', 'reception'] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->postJson(route('appointments.updateStatus', $appointment), [
                'status' => 'confirmed', 'assigned_staff_ids' => [],
            ])->assertOk();
    }

    foreach (['staff', 'customer'] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->postJson(route('appointments.updateStatus', $appointment), [
                'status' => 'confirmed', 'assigned_staff_ids' => [],
            ])->assertForbidden();
    }
});

it('rejects invalid public bookings without creating partial records', function (array $payload, string $field) {
    comprehensiveService();
    $this->post(route('appointments.store'), $payload)->assertSessionHasErrors($field);
    $this->assertDatabaseCount('appointments', 0);
    $this->assertDatabaseCount('clients', 0);
})->with([
    'missing client name' => [[
        'contact_number' => '09171234567', 'service_ids' => [1],
        'date' => '2030-01-01', 'time' => '10:00',
    ], 'full_name'],
    'invalid phone number' => [[
        'full_name' => 'Invalid Phone', 'contact_number' => '123', 'service_ids' => [1],
        'date' => '2030-01-01', 'time' => '10:00',
    ], 'contact_number'],
    'invalid appointment time' => [[
        'full_name' => 'Invalid Time', 'contact_number' => '09171234567', 'service_ids' => [1],
        'date' => '2030-01-01', 'time' => '08:00',
    ], 'time'],
]);

it('requires consent before staff can complete a protected service', function () {
    $template = ConsentTemplate::create([
        'name' => 'Protected Consent', 'form_key' => 'protected-test',
        'terms' => str_repeat('Protected terms. ', 10), 'is_active' => true,
    ]);
    $service = comprehensiveService([
        'name' => 'Protected Service', 'requires_consent' => true,
        'consent_template_id' => $template->id,
    ]);
    [$appointment, $participant] = comprehensiveAppointment($service);
    $reception = User::factory()->create(['role' => 'reception']);
    $staff = User::factory()->create(['role' => 'staff']);
    AppointmentServiceAssignment::create(['appointment_participant_id' => $participant->id, 'service_id' => $service->id, 'user_id' => $staff->id]);
    $route = route('appointments.services.status', [$appointment, $participant, $service]);

    $this->actingAs($reception)->patchJson($route, ['status' => 'completed'])
        ->assertUnprocessable()->assertJson(['success' => false]);

    $this->actingAs($reception)->postJson(route('appointments.consent.store', $appointment), [
        'consent_accepted' => true,
        'consent_signature' => 'data:image/png;base64,'.base64_encode('signature'),
        'participant_id' => $participant->id,
        'consent_template_id' => $template->id,
    ])->assertOk();

    $this->actingAs($reception)->patchJson($route, ['status' => 'completed'])->assertOk();
    expect($appointment->fresh()->status)->toBe('completed');
});

it('preserves readable notes when a service is rescheduled', function () {
    $service = comprehensiveService();
    [$appointment, $participant] = comprehensiveAppointment($service);
    $reception = User::factory()->create(['role' => 'reception']);

    $response = $this->actingAs($reception)->patchJson(route('appointments.services.status', [
        $appointment, $participant, $service,
    ]), [
        'status' => 'scheduled', 'scheduled_date' => now()->addDays(3)->toDateString(),
        'scheduled_time' => '14:00', 'notes' => 'Client requested afternoon.',
    ])->assertOk();

    $newAppointment = Appointment::findOrFail($response->json('new_appointment_id'));
    expect($newAppointment->notes)->toContain('— Client requested afternoon.')
        ->and($newAppointment->notes)->not->toContain('â€”');
});
