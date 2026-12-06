<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UsageExportController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $bookings = Booking::where('tenant_id', $request->user()->tenant_id)
            ->with(['facility.building', 'facility.bookings', 'user.bookings', 'approver'])
            ->orderBy('starts_at')
            ->get();

        $rows = $bookings->map(fn (Booking $booking) => [
            $booking->uuid,
            $booking->facility->building->name,
            $booking->facility->name,
            $booking->facility->type,
            $booking->starts_at->format('Y-m-d'),
            $booking->starts_at->format('H:i'),
            $booking->ends_at->format('H:i'),
            round($booking->starts_at->diffInMinutes($booking->ends_at) / 60, 2),
            $booking->facility->bookings->count(),
            $booking->user->name,
            $booking->user->role,
            $booking->user->bookings->count(),
            $booking->purpose,
            $booking->attendees,
            $booking->status,
            $booking->approver?->name,
        ]);

        $header = [
            'Reference', 'Building', 'Facility', 'Type', 'Date', 'Start', 'End', 'Hours', 'Facility bookings (all)',
            'Booked by', 'Role', 'Their bookings (all)', 'Purpose', 'Attendees', 'Status', 'Approved by',
        ];

        $lines = collect([$header])->merge($rows)->map(fn (array $row) => collect($row)
            ->map(fn ($value) => '"'.str_replace('"', '""', (string) $value).'"')
            ->implode(','));

        return response($lines->implode("\n")."\n", 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="usage-'.now()->format('Y-m-d').'.csv"',
        ]);
    }
}
