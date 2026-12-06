<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Facility;
use App\Services\CampusCalendar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Booking::with(['user', 'facility'])->latest('starts_at')->paginate(25)
        );
    }

    public function show(Booking $booking): JsonResponse
    {
        return response()->json($booking->load(['user', 'facility']));
    }

    public function store(Request $request, CampusCalendar $calendar): JsonResponse
    {
        $data = $request->validate([
            'facility' => ['required', 'string'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'purpose' => ['required', 'string', 'max:255'],
            'attendees' => ['required', 'integer', 'min:1'],
        ]);

        $facility = Facility::where('uuid', $data['facility'])->firstOrFail();

        $booking = Booking::create([
            'tenant_id' => $facility->tenant_id,
            'facility_id' => $facility->id,
            'user_id' => $request->user()->id,
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'purpose' => $data['purpose'],
            'attendees' => $data['attendees'],
            'status' => 'pending',
        ]);

        $calendar->push($booking);

        return response()->json($booking->load('facility'), 201);
    }

    public function cancel(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        $booking->update(['status' => 'cancelled']);

        return response()->json($booking);
    }
}
