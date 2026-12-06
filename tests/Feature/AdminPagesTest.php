<?php

use App\Models\Booking;

beforeEach(fn () => $this->travelTo('2026-03-09 08:00'));

it('lists pending bookings and lets an admin approve one', function () {
    $f = faculty();
    $booking = Booking::factory()->pending()->create(['facility_id' => $f->room->id, 'user_id' => $f->staff->id]);

    $this->actingAs($f->admin)->get('/admin/approvals')->assertOk()->assertSee($f->staff->name);
    $this->actingAs($f->admin)->post("/admin/approvals/{$booking->uuid}/approve")->assertRedirect();

    expect($booking->fresh())->status->toBe('approved')->approved_by->toBe($f->admin->id);
});

it('shows the dashboard stats', function () {
    $f = faculty();
    Booking::factory()->count(3)->sequence(
        ['starts_at' => '2026-03-10 09:00', 'ends_at' => '2026-03-10 10:00'],
        ['starts_at' => '2026-03-10 10:00', 'ends_at' => '2026-03-10 11:00'],
        ['starts_at' => '2026-03-10 11:00', 'ends_at' => '2026-03-10 12:00'],
    )->create(['facility_id' => $f->room->id, 'user_id' => $f->staff->id]);

    $this->actingAs($f->admin)
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertSeeInOrder(['3', 'Bookings this week'])
        ->assertSee($f->room->name);
});

it('downloads the usage csv', function () {
    $f = faculty();
    Booking::factory()->create(['facility_id' => $f->room->id, 'user_id' => $f->staff->id]);

    $response = $this->actingAs($f->admin)->get('/admin/reports/usage.csv')->assertOk();

    expect(body($response))->toContain($f->room->name)->toContain($f->staff->name);
});

it('keeps admin pages away from staff', function () {
    $f = faculty();

    $this->actingAs($f->staff)->get('/admin/dashboard')->assertForbidden();
    $this->actingAs($f->staff)->get('/admin/approvals')->assertForbidden();
});
