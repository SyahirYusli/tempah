<?php

namespace App\Actions;

use App\Mail\BookingReceived;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * The one place a booking is made. The website, the API and the CSV import all call it,
 * so a rule added here applies to all three.
 */
class CreateBooking
{
    /**
     * A broken rule throws a ValidationException: Laravel turns it into a form error on the
     * website and a 422 in the API, and the import catches it to skip the row.
     *
     * @param  array{starts_at: mixed, ends_at: mixed, purpose: string, attendees: int|string}  $data
     */
    public function handle(User $user, Facility $facility, array $data, string $status = 'pending'): Booking
    {
        $start = CarbonImmutable::parse($data['starts_at']);
        $end = CarbonImmutable::parse($data['ends_at']);

        if (! $facility->isOpenBetween($start, $end)) {
            throw ValidationException::withMessages(['starts_at' => 'The facility is closed at that time.']);
        }

        if ((int) $data['attendees'] > $facility->capacity) {
            throw ValidationException::withMessages(['attendees' => "The facility only fits {$facility->capacity} people."]);
        }

        if (Booking::overlapping($facility->id, $start->toDateTimeString(), $end->toDateTimeString())->exists()) {
            throw ValidationException::withMessages(['starts_at' => 'That time slot is already booked.']);
        }

        $booking = Booking::create([
            'tenant_id' => $facility->tenant_id,
            'facility_id' => $facility->id,
            'user_id' => $user->id,
            'starts_at' => $start,
            'ends_at' => $end,
            'purpose' => $data['purpose'],
            'attendees' => (int) $data['attendees'],
            'status' => $status,
        ]);

        // After the insert, so nobody gets an email about a booking that was not saved.
        Mail::to($user)->send(new BookingReceived($booking));

        return $booking;
    }
}
