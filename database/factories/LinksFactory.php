<?php

namespace Database\Factories;

use App\Models\Links;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Links>
 */
class LinksFactory extends Factory
{
    /**
     * `links.title` and `links.subtitle` are NOT NULL on the parent table, but
     * both are translated attributes, so the Translatable trait writes them to
     * the translation row and leaves the shadow columns unset. Copy them back,
     * the same way ProjectFactory does.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Links $links) {
            $links->setRawAttributes([
                ...$links->getAttributes(),
                'title' => $links->title,
                'subtitle' => $links->subtitle,
            ]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => $this->faker->sentence(3),
            'subtitle' => $this->faker->sentence(4),
            'link' => $this->faker->url(),
            'sort' => $this->faker->randomDigit(),
            'is_active' => $this->faker->boolean(),
        ];
    }
}
