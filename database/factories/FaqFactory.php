<?php

namespace Database\Factories;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Faq>
 */
class FaqFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // `title` and `description` are translated attributes: the
            // Translatable trait routes them into a translation row for the
            // current locale, which is what production data looks like and what
            // the public scope filters on.
            'title' => $this->faker->text(20),
            'description' => $this->faker->paragraph(),
            'sort' => $this->faker->randomDigit() + 1,
            'is_active' => 1,
            'created_by' => 1,
            'updated_by' => 1,
        ];
    }
}
