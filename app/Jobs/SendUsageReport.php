<?php

namespace App\Jobs;

use App\Mail\UsageReport;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendUsageReport implements ShouldQueue
{
    use Queueable;

    public function __construct(public Tenant $tenant, public string $date) {}

    public function handle(): void
    {
        $date = CarbonImmutable::parse($this->date);

        $bookings = Booking::whereDate('starts_at', $date)->active()->count();
        $cancelled = Booking::whereDate('starts_at', $date)->where('status', 'cancelled')->count();

        $busiest = Facility::where('tenant_id', $this->tenant->id)
            ->withCount(['bookings' => fn ($query) => $query->whereDate('starts_at', $date)->active()])
            ->orderByDesc('bookings_count')
            ->limit(5)
            ->get()
            ->pluck('bookings_count', 'name')
            ->all();

        foreach ($this->tenant->admins as $admin) {
            Mail::to($admin)->send(new UsageReport($this->tenant, $date, $bookings, $cancelled, $busiest));
        }
    }
}
