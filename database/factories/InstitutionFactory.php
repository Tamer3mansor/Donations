<?php

namespace Database\Factories;

use App\Models\Institution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Institution>
 */
class InstitutionFactory extends Factory
{
    protected $model = Institution::class;

    public function definition(): array
    {
        return [
            'name' => 'جهة '.fake()->unique()->numberBetween(1, 9999),
            'phone' => fake()->numerify('01#########'),
            'address' => fake()->address(),
            'currency' => 'EGP',
        ];
    }
}
