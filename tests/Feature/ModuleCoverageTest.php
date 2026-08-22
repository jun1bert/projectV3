<?php

use App\Models\Appointment;
use App\Models\Client;
use App\Models\GalleryImage;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('covers staff account creation updating deletion and admin protection', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post(route('staff.store'), [
        'name' => 'New Receptionist', 'email' => 'reception@example.com',
        'password' => 'secret12', 'role' => 'reception',
    ])->assertRedirect(route('staff.index'))->assertSessionHas('success');

    $user = User::where('email', 'reception@example.com')->firstOrFail();
    expect($user->role)->toBe('reception')->and(Hash::check('secret12', $user->password))->toBeTrue();

    $this->actingAs($admin)->put(route('staff.update', $user), [
        'name' => 'Updated Receptionist', 'email' => 'updated@example.com', 'role' => 'staff',
    ])->assertRedirect(route('staff.index'));
    expect($user->fresh()->name)->toBe('Updated Receptionist')->and($user->fresh()->role)->toBe('staff');

    $this->actingAs($admin)->delete(route('staff.destroy', $user))->assertSessionHas('success');
    $this->assertSoftDeleted('users', ['id' => $user->id]);

    $this->actingAs($admin)->delete(route('staff.destroy', $admin))
        ->assertSessionHas('error', 'Admin account cannot be deleted.');
    $this->assertDatabaseHas('users', ['id' => $admin->id]);
});

it('rejects invalid and unauthorized staff account changes', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $staff = User::factory()->create(['role' => 'staff']);

    $this->actingAs($admin)->post(route('staff.store'), [
        'name' => '', 'email' => 'not-an-email', 'password' => '123', 'role' => 'owner',
    ])->assertSessionHasErrors(['name', 'email', 'password', 'role']);

    $this->actingAs($staff)->get(route('staff.index'))->assertForbidden();
    $this->actingAs($staff)->post(route('staff.store'), [
        'name' => 'Forbidden', 'email' => 'forbidden@example.com',
        'password' => 'secret12', 'role' => 'admin',
    ])->assertForbidden();
});

it('covers the complete service catalog lifecycle and validation', function () {
    $management = User::factory()->create(['role' => 'management']);

    $this->actingAs($management)->post(route('services.store'), [
        'name' => 'Module Service', 'category' => 'Spa', 'price' => 900,
        'duration' => 45, 'session_count' => 1, 'description' => 'Initial description',
    ])->assertSessionHas('success');
    $service = Service::where('name', 'Module Service')->firstOrFail();

    $this->actingAs($management)->put(route('services.update', $service), [
        'name' => 'Updated Module Service', 'category' => 'Wellness', 'price' => 1100,
        'duration' => 60, 'session_count' => 3, 'description' => 'Updated', 'is_active' => 0,
    ])->assertSessionHas('success');
    expect($service->fresh()->name)->toBe('Updated Module Service')
        ->and((float) $service->fresh()->price)->toBe(1100.0)
        ->and($service->fresh()->is_active)->toBeFalse();

    $this->actingAs($management)->post(route('services.store'), [
        'name' => '', 'category' => '', 'price' => -1, 'duration' => 0, 'session_count' => 0,
    ])->assertSessionHasErrors(['name', 'category', 'price', 'duration', 'session_count']);

    $this->actingAs($management)->delete(route('services.destroy', $service))->assertSessionHas('success');
    $this->assertSoftDeleted('services', ['id' => $service->id]);
});

it('prevents reception and staff from modifying the service catalog', function () {
    $service = Service::create(['name' => 'Protected Catalog Service', 'category' => 'Spa', 'price' => 500, 'is_active' => true]);

    foreach (['reception', 'staff', 'customer'] as $role) {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user)->get(route('services.index'))->assertForbidden();
        $this->actingAs($user)->delete(route('services.destroy', $service))->assertForbidden();
    }
});

it('updates existing seeded services from the backup catalog and deactivates removed services', function () {
    Service::create([
        'category' => 'Pico Diode Laser Hair Removal',
        'name' => 'Pico Diode Laser - Upper Lip - 5 Sessions',
        'price' => 1,
        'duration' => null,
        'session_count' => 1,
        'is_active' => false,
    ]);
    Service::create([
        'category' => 'Legacy',
        'name' => 'Removed Legacy Service',
        'price' => 0,
        'duration' => null,
        'session_count' => 1,
        'is_active' => true,
    ]);

    $this->seed(ServiceSeeder::class);

    $package = Service::where('name', 'Pico Diode Laser - Upper Lip - 5 Sessions')->firstOrFail();
    $botox = Service::where('name', 'Botox')->firstOrFail();
    $sclerotherapy = Service::where('name', 'Sclerotherapy - Per mL')->firstOrFail();
    $removedService = Service::where('name', 'Removed Legacy Service')->firstOrFail();

    expect($package->session_count)->toBe(5)
        ->and((float) $package->price)->toBe(3500.0)
        ->and($package->is_active)->toBeTrue()
        ->and((float) $botox->price)->toBe(180.0)
        ->and($botox->category)->toBe('Aesthetic Services')
        ->and($botox->requires_consent)->toBeTrue()
        ->and((float) $sclerotherapy->price)->toBe(2000.0)
        ->and($sclerotherapy->requires_consent)->toBeTrue()
        ->and($removedService->is_active)->toBeFalse();
});

it('covers gallery upload visibility public rendering and deletion', function () {
    Storage::fake('public');
    $reception = User::factory()->create(['role' => 'reception']);

    $this->actingAs($reception)->post(route('gallery.store'), [
        'images' => [UploadedFile::fake()->createWithContent(
            'salon.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
        )],
        'title' => 'Salon Result', 'caption' => 'Published work', 'is_published' => true,
    ])->assertSessionHas('success', '1 image(s) uploaded.');

    $image = GalleryImage::firstOrFail();
    Storage::disk('public')->assertExists($image->path);
    $this->get(route('welcome'))->assertOk()->assertSee('Salon Result');

    $this->actingAs($reception)->patch(route('gallery.togglePublish', $image))->assertSessionHas('success');
    expect($image->fresh()->is_published)->toBeFalse();
    $this->get(route('welcome'))->assertDontSee('Salon Result');

    $this->actingAs($reception)->delete(route('gallery.destroy', $image))->assertSessionHas('success');
    Storage::disk('public')->assertMissing($image->path);
    $this->assertDatabaseMissing('gallery_images', ['id' => $image->id]);
});

it('rejects invalid gallery files and unauthorized gallery access', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->create(['role' => 'customer']);

    $this->actingAs($admin)->post(route('gallery.store'), [
        'images' => [UploadedFile::fake()->create('payload.php', 10, 'application/x-php')],
    ])->assertSessionHasErrors('images.0');
    $this->assertDatabaseCount('gallery_images', 0);

    $this->actingAs($customer)->get(route('gallery.index'))->assertForbidden();
});

it('renders grouped customer bookings as separate service records with reschedule details', function () {
    $service = Service::create(['name' => 'Customer Portal Service', 'category' => 'Spa', 'price' => 500, 'is_active' => true]);
    $customer = User::factory()->create([
        'name' => 'Grouped Customer', 'email' => 'grouped@example.com',
        'phone' => '+639171234568', 'role' => 'customer', 'email_verified_at' => now(),
    ]);
    $client = Client::create(['full_name' => 'Grouped Customer', 'contact_number' => '09171234568', 'user_id' => $customer->id]);

    $appointment = Appointment::create([
        'full_name' => 'Grouped Customer', 'contact_number' => '09171234568', 'client_id' => $client->id,
        'service_id' => $service->id, 'price_at_booking' => 1000, 'party_size' => 2,
        'date' => now()->addDay()->toDateString(), 'time' => '11:00', 'status' => 'confirmed', 'booking_type' => 'online',
    ]);
    $primary = $appointment->participants()->create(['name' => 'Grouped Customer', 'position' => 1]);
    $primary->services()->attach($service->id, ['price_at_booking' => 500, 'status' => 'scheduled']);
    $rescheduledAppointment = Appointment::create([
        'full_name' => 'Grouped Customer Rescheduled', 'contact_number' => '09171234568', 'client_id' => $client->id,
        'service_id' => $service->id, 'price_at_booking' => 500, 'date' => now()->addDays(2)->toDateString(),
        'time' => '12:00', 'status' => 'confirmed', 'booking_type' => 'rescheduled',
    ]);
    $guest = $appointment->participants()->create(['name' => 'Guest Client', 'position' => 2]);
    $guest->services()->attach($service->id, ['price_at_booking' => 500, 'status' => 'rescheduled', 'scheduled_date' => now()->addDays(2)->toDateString(), 'scheduled_time' => '12:00', 'reschedule_count' => 1, 'rescheduled_to_appointment_id' => $rescheduledAppointment->id]);

    $this->actingAs($customer)->get(route('customer.bookings.index'))
        ->assertOk()
        ->assertSee('data-customer-service-record', false)
        ->assertSee('Grouped Customer')
        ->assertSee('Guest Client')
        ->assertSee('Rescheduled')
        ->assertSee('to appointment #'.$rescheduledAppointment->id);
});

it('keeps the customer portal isolated and links matching legacy clients', function () {
    $service = Service::create(['name' => 'Customer Portal Service', 'category' => 'Spa', 'price' => 500, 'is_active' => true]);
    $customer = User::factory()->create([
        'name' => 'Legacy Client', 'email' => 'legacy@example.com',
        'phone' => '+639171234567', 'role' => 'customer', 'email_verified_at' => now(),
    ]);
    $client = Client::create(['full_name' => 'Legacy Client', 'contact_number' => '09171234567']);
    Appointment::create([
        'full_name' => 'Legacy Client', 'contact_number' => '09171234567', 'client_id' => $client->id,
        'service_id' => $service->id, 'price_at_booking' => 500, 'date' => now()->addDay()->toDateString(),
        'time' => '11:00', 'status' => 'confirmed', 'booking_type' => 'online',
    ]);
    Appointment::create([
        'full_name' => 'Private Other Client', 'contact_number' => '09179999999',
        'service_id' => $service->id, 'price_at_booking' => 500, 'date' => now()->addDay()->toDateString(),
        'time' => '12:00', 'status' => 'confirmed', 'booking_type' => 'online',
    ]);

    $this->actingAs($customer)->get(route('customer.bookings.index'))
        ->assertOk()->assertSee('Customer Portal Service')->assertDontSee('Private Other Client');
    expect($client->fresh()->user_id)->toBe($customer->id)
        ->and($client->fresh()->email)->toBe('legacy@example.com');

    $staff = User::factory()->create(['role' => 'staff', 'email_verified_at' => now()]);
    $this->actingAs($staff)->get(route('customer.bookings.index'))->assertForbidden();
});

it('enforces reports and module page access by role', function () {
    $allowed = ['admin', 'management'];
    foreach (['admin', 'management', 'reception', 'staff', 'customer'] as $role) {
        $user = User::factory()->create(['role' => $role, 'email_verified_at' => now()]);
        $response = $this->actingAs($user)->get(route('reports.index'));
        in_array($role, $allowed, true) ? $response->assertOk() : $response->assertForbidden();
    }

    auth()->logout();
    $this->get(route('welcome'))->assertOk();
    $this->get(route('login'))->assertOk();
    $this->get(route('register'))->assertOk();
});
