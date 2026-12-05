<?php

namespace Database\Factories;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'firstname' => $this->faker->name,
            'lastname' => $this->faker->name,
            'company_name' => $this->faker->company,
            'email' => $this->faker->unique()->safeEmail,
            'email_verified_at' => now(),
            // Plaintext on purpose: User::setPasswordAttribute() bcrypts whatever it
            // receives, so a hash given here would be stored hashed twice and no
            // password could ever authenticate a factory user.
            'password' => 'password',
            'remember_token' => Str::random(10),
            'is_active' => 1,
            'updated_at' => Carbon::now()->timestamp,
            'created_at' => Carbon::now()->timestamp,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
