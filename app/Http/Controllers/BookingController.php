<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Services\CampusCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $bookings = $request->user()->bookings()
            ->with('facility.building')
            ->orderByDesc('starts_at')
            ->paginate(15);

        return view('bookings.index', compact('bookings'));
    }

    public function store(StoreBookingRequest $request, CampusCalendar $calendar): RedirectResponse
    {
        $facility = $request->facility();

        $booking = Booking::create([
            'tenant_id' => $facility->tenant_id,
            'facility_id' => $facility->id,
            'user_id' => $request->user()->id,
            'starts_at' => $request->date('starts_at'),
            'ends_at' => $request->date('ends_at'),
            'purpose' => $request->string('purpose')->toString(),
            'attendees' => $request->integer('attendees'),
            'status' => 'pending',
        ]);

        $calendar->push($booking);

        return redirect()->route('bookings.show', $booking)
            ->with('status', 'Booking received. An admin will confirm it shortly.');
    }

    public function show(Booking $booking): View
    {
        $booking->load(['facility.building', 'user', 'approver']);

        return view('bookings.show', compact('booking'));
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->user_id === $request->user()->id || $request->user()->isAdmin(), 403);

        if ($booking->isActive()) {
            $booking->update(['status' => 'cancelled']);
        }

        return redirect()->route('bookings.index')->with('status', 'Booking cancelled.');
    }
}
