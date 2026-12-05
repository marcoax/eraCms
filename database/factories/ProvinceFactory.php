<?php

namespace Database\Factories;

use App\Models\Country;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Country>
 */
class ProvinceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [

            'title' => $this->faker->text(20),
            'code' => $this->faker->countryCode,
            'state_id' => 1,
            'country_iso_code' => $this->faker->countryCode,

        ];
    }
}
