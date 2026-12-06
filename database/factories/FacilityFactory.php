<?php

namespace Database\Factories;

use App\Models\Building;
use App\Models\Facility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Facility>
 */
class FacilityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => fn (array $attributes) => Building::find($attributes['building_id'])?->tenant_id,
            'building_id' => Building::factory(),
            'name' => 'Room '.fake()->unique()->numberBetween(100, 9999),
            'type' => 'room',
            'capacity' => 40,
            'opens_at' => '08:00:00',
            'closes_at' => '18:00:00',
        ];
    }

    public function hall(): static
    {
        return $this->state(fn () => [
            'name' => 'Hall '.fake()->unique()->numberBetween(1, 999),
            'type' => 'hall',
            'capacity' => 300,
            'opens_at' => '08:00:00',
            'closes_at' => '22:00:00',
        ]);
    }
}
