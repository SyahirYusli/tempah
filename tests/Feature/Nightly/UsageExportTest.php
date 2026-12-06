<?php

use App\Models\Booking;

$export = new ArrayObject;

it('exports usage as csv', function () use ($export) {
    $f = faculty();
    Booking::factory()->count(3)->sequence(
        ['starts_at' => '2026-03-10 09:00', 'ends_at' => '2026-03-10 10:00'],
        ['starts_at' => '2026-03-10 10:00', 'ends_at' => '2026-03-10 11:00'],
        ['starts_at' => '2026-03-10 11:00', 'ends_at' => '2026-03-10 12:00'],
    )->create(['facility_id' => $f->room->id, 'user_id' => $f->staff->id]);

    $export['csv'] = body($this->actingAs($f->admin)->get('/admin/reports/usage.csv')->assertOk());

    expect($export['csv'])->toContain('Facility');
})->group('nightly');

it('writes one line per booking in the export', function () use ($export) {
    $lines = array_filter(explode("\n", trim($export['csv'] ?? '')));

    expect($lines)->toHaveCount(4);
})->group('nightly');
