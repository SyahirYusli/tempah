<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $bookings = Booking::where('tenant_id', $request->user()->tenant_id)
            ->where('status', 'pending')
            ->with(['facility.building', 'user'])
            ->orderBy('starts_at')
            ->paginate(20);

        return view('admin.approvals', compact('bookings'));
    }

    public function approve(Request $request, Booking $booking): RedirectResponse
    {
        $booking->update(['status' => 'approved', 'approved_by' => $request->user()->id]);

        return back()->with('status', 'Booking approved.');
    }

    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        $booking->update(['status' => 'rejected', 'approved_by' => $request->user()->id]);

        return back()->with('status', 'Booking rejected.');
    }
}
