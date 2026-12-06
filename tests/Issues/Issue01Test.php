<?php

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-03-09 08:00');
    fakeCalendar();
});

it('rejects an out-of-hours booking on the web and the api with the same message', function () {
    $f = faculty();
    $lateNight = bookingPayload($f->hall, '2026-03-10 23:00', '2026-03-10 23:59');

    $this->actingAs($f->staff)
        ->post('/bookings', $lateNight)
        ->assertSessionHasErrors(['starts_at' => 'The facility is closed at that time.']);

    $this->actingAs($f->staff, 'sanctum')
        ->postJson('/api/v1/bookings', $lateNight)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['starts_at' => 'The facility is closed at that time.']);

    expect(Booking::count())->toBe(0);
});

it('rejects an overlapping booking on the web and the api with the same message', function () {
    $f = faculty();
    Booking::factory()->at('2026-03-10 10:00', '2026-03-10 11:00')->create([
        'facility_id' => $f->room->id, 'user_id' => $f->student->id,
    ]);
    $overlap = bookingPayload($f->room, '2026-03-10 10:30', '2026-03-10 11:30');

    $this->actingAs($f->staff)
        ->post('/bookings', $overlap)
        ->assertSessionHasErrors(['starts_at' => 'That time slot is already booked.']);

    $this->actingAs($f->staff, 'sanctum')
        ->postJson('/api/v1/bookings', $overlap)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['starts_at' => 'That time slot is already booked.']);

    expect(Booking::count())->toBe(1);
});

it('sends no confirmation email when the booking cannot be saved', function () {
    $f = faculty();
    Mail::fake();

    DB::connection()->beforeExecuting(function (string $sql): void {
        if (str_starts_with($sql, 'insert into "bookings"')) {
            throw new RuntimeException('The database went away.');
        }
    });

    $this->actingAs($f->staff)->post('/bookings', bookingPayload($f->room));

    expect(Booking::count())->toBe(0)
        ->and(mailTo($f->staff->email))->toBeEmpty();
});

it('applies the same rules to bookings:import', function () {
    $f = faculty();
    $file = tempnam(sys_get_temp_dir(), 'import');
    file_put_contents($file, implode("\n", [
        'facility,email,starts_at,ends_at,purpose,attendees',
        "{$f->room->uuid},{$f->staff->email},2026-03-10 10:00,2026-03-10 11:00,Seminar,12",
        "{$f->room->uuid},{$f->staff->email},2026-03-10 19:00,2026-03-10 20:00,Night class,12",
        "{$f->room->uuid},{$f->student->email},2026-03-10 10:30,2026-03-10 11:30,Study group,4",
        "{$f->room->uuid},{$f->student->email},2026-03-14 10:00,2026-03-14 11:00,Saturday revision,4",
    ])."\n");

    $this->artisan('bookings:import', ['file' => $file]);

    expect(Booking::pluck('purpose')->all())->toBe(['Seminar']);
});
