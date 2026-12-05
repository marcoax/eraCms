<?php

namespace Database\Factories;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SocialAccount>
 */
class SocialAccountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'provider' => $this->faker->randomElement(['google', 'facebook', 'github']),
            'provider_id' => $this->faker->unique()->numerify('##########'),
            'name' => $this->faker->name(),
            'nickname' => $this->faker->userName(),
            'token' => Str::random(40),
        ];
    }
}
