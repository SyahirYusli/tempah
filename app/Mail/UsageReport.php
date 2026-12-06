<?php

namespace App\Mail;

use App\Models\Tenant;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UsageReport extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, int>  $busiest
     */
    public function __construct(
        public Tenant $tenant,
        public CarbonInterface $date,
        public int $bookings,
        public int $cancelled,
        public array $busiest,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Daily usage report: '.$this->tenant->name.', '.$this->date->format('j M Y'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.usage-report');
    }
}
