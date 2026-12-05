<?php

namespace Database\Factories;

use App\Models\Media;
use App\Models\News;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * The `media` table has no default on `collection_name`, so it is required.
     * The default state builds an Attached Media; use `library()` for a Media
     * Library one.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->word();

        return [
            'media_category_id' => 1,
            'model_id' => News::factory(),
            'model_type' => News::class,
            'collection_name' => 'images',
            'file_name' => $name.'.jpg',
            'file_ext' => 'jpg',
        ];
    }

    /**
     * A media that belongs to no content and lives in the Media Library.
     */
    public function library(): static
    {
        return $this->state(fn (array $attributes): array => [
            'model_id' => null,
            'model_type' => null,
            'media_category_id' => null,
        ]);
    }
}
