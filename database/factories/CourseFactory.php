<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'title' => fake()->sentence(3),
            // In the future by default, so that `is_active => true` on a
            // fixture means what it looks like: the API filters courses that
            // have already started out of both `index` and `show`.
            'date_start' => fake()->dateTimeBetween('+1 week', '+1 year')->format('Y-m-d'),
            'date_end' => fake()->optional()->dateTimeBetween('+1 year', '+2 years')?->format('Y-m-d'),
            'duration' => fake()->optional()->word(),
            'timetable' => fake()->optional()->word(),
            'subtitle' => fake()->optional()->sentence(4),
            'location' => fake()->optional()->city(),
            'description' => fake()->optional()->paragraph(),
            'link' => fake()->optional()->url(),
            'image' => null,
            'is_active' => true,
        ];
    }
}
