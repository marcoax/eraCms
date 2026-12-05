<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    /**
     * `locations.title` is NOT NULL on the parent table while `title` is a
     * translated attribute, so the shadow column has to be written back the
     * same way ProjectFactory does it.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Location $location) {
            $location->setRawAttributes([
                ...$location->getAttributes(),
                'title' => $location->title,
                'slug' => $location->slug,
            ]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = $this->faker->company();

        return [
            // The locale-keyed form, as ProjectFactory uses: it is the only one
            // that can reach `created_by` and `update_by`, which are NOT NULL on
            // `location_translations` and are not translated attributes.
            app()->getLocale() => [
                'title' => $title,
                'subtitle' => $this->faker->catchPhrase(),
                'slug' => Str::slug($title),
                'description' => $this->faker->paragraph(),
                'info' => $this->faker->sentence(),
                'created_by' => 1,
                'update_by' => 1,
            ],
            // Not translated, and NOT NULL on `locations`.
            'full_address' => $this->faker->address(),
            'street' => $this->faker->streetName(),
            'number' => (string) $this->faker->buildingNumber(),
            'zip_code' => $this->faker->postcode(),
            'city' => $this->faker->city(),
            'province' => $this->faker->stateAbbr(),
            'country_code' => 'ITA',
            'phone' => $this->faker->phoneNumber(),
            'email' => $this->faker->companyEmail(),
            'lat' => $this->faker->latitude(),
            'lng' => $this->faker->longitude(),
            'sort' => $this->faker->randomDigit(),
            'is_active' => 1,
        ];
    }
}
