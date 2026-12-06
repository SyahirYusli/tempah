<?php

namespace App\Observers;

use App\Mail\BookingReceived;
use App\Models\Booking;
use Illuminate\Support\Facades\Mail;

class BookingObserver
{
    public function creating(Booking $booking): void
    {
        Mail::to($booking->user)->send(new BookingReceived($booking));
    }
}
