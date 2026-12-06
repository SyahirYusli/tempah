<?php

use App\Models\Booking;

it('lets staff book a room for tomorrow morning', function () {
    $f = faculty();
    $tomorrow = now()->addDay()->setTime(10, 0);

    $this->actingAs($f->staff)
        ->post('/bookings', bookingPayload($f->room, $tomorrow->format('Y-m-d H:i'), $tomorrow->addHour()->format('Y-m-d H:i')))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(Booking::count())->toBe(1);
})->group('nightly');
