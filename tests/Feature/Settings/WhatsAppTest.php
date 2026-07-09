<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('whatsapp settings page is displayed', function () {
    $this->actingAs($user = User::factory()->create());

    $this->get(route('whatsapp.edit'))->assertOk();
});

test('whatsapp settings page requires authentication', function () {
    $this->get(route('whatsapp.edit'))->assertRedirect('/login');
});

test('whatsapp settings page shows link to dashboard', function () {
    $this->actingAs($user = User::factory()->create());

    $response = $this->get(route('whatsapp.edit'));

    $response->assertSee('Open WhatsApp Dashboard');
    $response->assertSee(route('whatsapp.ui.dashboard'));
});
