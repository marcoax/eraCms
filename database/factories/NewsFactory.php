<?php

namespace Database\Factories;

use App\Models\News;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<News>
 */
class NewsFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        $title = $this->faker->text(20);
        $slug = Str::slug($title, '-');

        return [
            'domain' => 'Test',
            app()->getLocale() => [
                'title' => $title,
                'description' => $this->faker->sentence(),
                'slug' => $slug,
                'created_by' => 1,
                'update_by' => 1,
            ],
            'published_at' => $this->faker->date(),
            'sort' => $this->faker->randomDigit(),
            'is_active' => 1,
        ];
    }
}
