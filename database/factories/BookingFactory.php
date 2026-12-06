<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => fn (array $attributes) => Facility::find($attributes['facility_id'])?->tenant_id,
            'facility_id' => Facility::factory(),
            'user_id' => fn (array $attributes) => User::factory()->state([
                'tenant_id' => Facility::find($attributes['facility_id'])?->tenant_id,
            ]),
            'starts_at' => '2026-03-10 10:00:00',
            'ends_at' => '2026-03-10 11:00:00',
            'purpose' => fake()->randomElement(['Tutorial', 'Lab session', 'Club meeting', 'Seminar', 'Project review']),
            'attendees' => 10,
            'status' => 'approved',
        ];
    }

    public function at(string $startsAt, string $endsAt): static
    {
        return $this->state(fn () => ['starts_at' => $startsAt, 'ends_at' => $endsAt]);
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => 'pending']);
    }
}
