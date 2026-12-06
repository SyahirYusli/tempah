<?php

use App\Models\Booking;
use App\Models\User;

beforeEach(function () {
    $this->travelTo('2026-03-09 08:00');
    fakeCalendar();
});

it('issues a token for the mobile app', function () {
    $user = User::factory()->create();

    $this->postJson('/api/v1/tokens', ['email' => $user->email, 'password' => 'password', 'device_name' => 'phone'])
        ->assertCreated()
        ->assertJsonStructure(['token']);
});

it('lists facilities for the signed-in user', function () {
    $f = faculty();

    $this->actingAs($f->staff, 'sanctum')
        ->getJson('/api/v1/facilities')
        ->assertOk()
        ->assertJsonFragment(['uuid' => $f->room->uuid]);
});

it('books a facility through the api', function () {
    $f = faculty();

    $response = $this->actingAs($f->staff, 'sanctum')
        ->postJson('/api/v1/bookings', bookingPayload($f->room))
        ->assertCreated();

    $booking = Booking::sole();
    $response->assertJsonFragment(['uuid' => $booking->uuid]);
    expect($booking->user_id)->toBe($f->staff->id);
});

it('lists and shows my bookings', function () {
    $f = faculty();
    $booking = Booking::factory()->create(['facility_id' => $f->room->id, 'user_id' => $f->staff->id]);

    $this->actingAs($f->staff, 'sanctum')->getJson('/api/v1/bookings')
        ->assertOk()->assertJsonFragment(['uuid' => $booking->uuid]);

    $this->actingAs($f->staff, 'sanctum')->getJson("/api/v1/bookings/{$booking->uuid}")
        ->assertOk()->assertJsonFragment(['uuid' => $booking->uuid]);
});
