<?php

use App\Models\Facility;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->travelTo('2026-03-09 08:00'));

/**
 * Inserts $count approved one-hour bookings spread over the facilities, starting Monday 9 March 2026.
 *
 * @param  array<int, Facility>  $facilities
 * @param  array<int, User>  $users
 */
function insertBookings(array $facilities, array $users, int $count, int $perDay, ?User $approver = null): void
{
    $rows = [];
    $monday = CarbonImmutable::parse('2026-03-09');

    for ($i = 0; $i < $count; $i++) {
        $facility = $facilities[$i % count($facilities)];
        $slot = intdiv($i, count($facilities));
        $day = $monday->addWeeks(intdiv(intdiv($slot, $perDay), 5))->addDays(intdiv($slot, $perDay) % 5);
        $start = $day->setTime(8 + $slot % $perDay, 0);

        $rows[] = [
            'uuid' => (string) Str::uuid(),
            'tenant_id' => $facility->tenant_id,
            'facility_id' => $facility->id,
            'user_id' => $users[$i % count($users)]->id,
            'starts_at' => $start,
            'ends_at' => $start->addHour(),
            'purpose' => 'Tutorial',
            'attendees' => 10,
            'status' => 'approved',
            'approved_by' => $approver?->id,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    foreach (array_chunk($rows, 500) as $chunk) {
        DB::table('bookings')->insert($chunk);
    }
}

it('renders the week calendar for 20 rooms in at most 10 queries', function () {
    $f = faculty();
    $rooms = Facility::factory()->count(18)->create(['building_id' => $f->building->id])->all();
    $users = User::factory()->count(10)->create(['tenant_id' => $f->tenant->id])->all();
    insertBookings([$f->room, $f->hall, ...$rooms], $users, 200, 2, $f->admin);

    DB::enableQueryLog();

    $this->actingAs($f->staff)
        ->get('/facilities?week=2026-03-09')
        ->assertOk()
        ->assertSee($users[9]->name)
        ->assertSee(end($rooms)->name);

    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(10);
});

it('exports 4,000 bookings to csv in under 16 MB of memory', function () {
    $f = faculty();
    $rooms = Facility::factory()->count(38)->create(['building_id' => $f->building->id])->all();
    $users = User::factory()->count(20)->create(['tenant_id' => $f->tenant->id])->all();
    insertBookings([$f->room, $f->hall, ...$rooms], $users, 4000, 10, $f->admin);

    memory_reset_peak_usage();
    $before = memory_get_usage();

    $csv = body($this->actingAs($f->admin)->get('/admin/reports/usage.csv')->assertOk());

    $used = memory_get_peak_usage() - $before;
    $lines = array_filter(explode("\n", trim($csv)));

    expect($lines)->toHaveCount(4001)
        ->and($used)->toBeLessThan(16 * 1024 * 1024);
});
