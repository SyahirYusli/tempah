<?php

namespace App\Console\Commands;

use App\Jobs\SendUsageReport;
use App\Models\Tenant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('reports:usage {--date= : Day to report on, defaults to yesterday}')]
#[Description("Send each faculty's admins yesterday's usage report")]
class SendUsageReports extends Command
{
    public function handle(): int
    {
        $date = $this->option('date') ?: today()->subDay()->toDateString();

        foreach (Tenant::all() as $tenant) {
            SendUsageReport::dispatch($tenant, $date);
        }

        $this->info("Usage reports queued for {$date}.");

        return self::SUCCESS;
    }
}
