<?php

it('returns a successful response', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});

it('allows clients to browse the public service catalog', function () {
    \App\Models\Service::create([
        'name' => 'Catalog Service',
        'category' => 'Nails',
        'price' => 500,
        'duration' => 60,
        'session_count' => 1,
        'is_active' => true,
    ]);

    $this->get(route('service-catalog'))
        ->assertOk()
        ->assertSee('Service catalog')
        ->assertSee('Catalog Service')
        ->assertSee('Add to booking');
});
