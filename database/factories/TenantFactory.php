<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        $name = 'Faculty of '.fake()->unique()->randomElement([
            'Computing', 'Engineering', 'Science', 'Arts', 'Law', 'Medicine', 'Business', 'Education',
        ]).' '.fake()->unique()->numberBetween(1, 9999);

        return [
            'name' => $name,
            'domain' => Str::slug($name).'.example.test',
        ];
    }
}
