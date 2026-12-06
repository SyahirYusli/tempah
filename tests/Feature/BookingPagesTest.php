<?php

use App\Models\Booking;

beforeEach(function () {
    $this->travelTo('2026-03-09 08:00');
    fakeCalendar();
});

it('lets staff request a booking', function () {
    $f = faculty();

    $this->actingAs($f->staff)
        ->post('/bookings', bookingPayload($f->room))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $booking = Booking::sole();
    expect($booking->user_id)->toBe($f->staff->id)
        ->and($booking->status)->toBe('pending');
});

it('rejects a booking outside opening hours on the web form', function () {
    $f = faculty();

    $this->actingAs($f->staff)
        ->post('/bookings', bookingPayload($f->room, '2026-03-10 19:00', '2026-03-10 20:00'))
        ->assertSessionHasErrors(['starts_at' => 'The facility is closed at that time.']);

    expect(Booking::count())->toBe(0);
});

it('lists my bookings and shows one', function () {
    $f = faculty();
    $booking = Booking::factory()->create(['facility_id' => $f->room->id, 'user_id' => $f->staff->id]);

    $this->actingAs($f->staff)->get('/bookings')->assertOk()->assertSee($f->room->name);
    $this->actingAs($f->staff)->get("/bookings/{$booking->uuid}")->assertOk()->assertSee($booking->uuid);
});

it('lets me cancel my own booking', function () {
    $f = faculty();
    $booking = Booking::factory()->at('2026-03-11 10:00', '2026-03-11 11:00')->create([
        'facility_id' => $f->room->id, 'user_id' => $f->staff->id,
    ]);

    $this->actingAs($f->staff)->post("/bookings/{$booking->uuid}/cancel")->assertRedirect();

    expect($booking->fresh()->status)->toBe('cancelled');
});
