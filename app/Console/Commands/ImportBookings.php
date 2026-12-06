<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bookings:import {file : CSV with facility,email,starts_at,ends_at,purpose,attendees}')]
#[Description('Import bookings from a CSV export of the old booking spreadsheet')]
class ImportBookings extends Command
{
    public function handle(): int
    {
        $handle = fopen($this->argument('file'), 'r');

        if ($handle === false) {
            $this->error('Cannot open '.$this->argument('file'));

            return self::FAILURE;
        }

        $header = fgetcsv($handle, escape: '\\');
        $imported = 0;

        while (($row = fgetcsv($handle, escape: '\\')) !== false) {
            $data = array_combine($header, $row);

            $facility = Facility::where('uuid', $data['facility'])->first();
            $user = User::where('email', $data['email'])->first();

            if (! $facility || ! $user) {
                $this->warn("Skipped: unknown facility or user ({$data['facility']}, {$data['email']})");

                continue;
            }

            Booking::create([
                'tenant_id' => $facility->tenant_id,
                'facility_id' => $facility->id,
                'user_id' => $user->id,
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'purpose' => $data['purpose'],
                'attendees' => (int) $data['attendees'],
                'status' => 'approved',
            ]);

            $imported++;
        }

        fclose($handle);

        $this->info("Imported {$imported} bookings.");

        return self::SUCCESS;
    }
}
