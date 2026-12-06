<?php

use App\Models\Booking;

beforeEach(fn () => $this->travelTo('2026-03-09 08:00'));

it('shows the week calendar with facilities and their bookings', function () {
    $f = faculty();
    Booking::factory()->at('2026-03-10 10:00', '2026-03-10 11:00')->create([
        'facility_id' => $f->room->id, 'user_id' => $f->student->id,
    ]);

    $this->actingAs($f->staff)
        ->get('/facilities?week=2026-03-09')
        ->assertOk()
        ->assertSee($f->tenant->name)
        ->assertSee($f->room->name)
        ->assertSee($f->hall->name)
        ->assertSee('10:00–11:00')
        ->assertSee($f->student->name);
});

it('shows a facility with its booking form', function () {
    $f = faculty();

    $this->actingAs($f->staff)
        ->get("/facilities/{$f->room->uuid}")
        ->assertOk()
        ->assertSee($f->room->name)
        ->assertSee('Request booking');
});
