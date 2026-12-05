<?php

namespace Database\Factories;

use App\eraCms\Admin\Dictionary\AiFeature;
use App\Models\AiGeneration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiGeneration>
 */
class AiGenerationFactory extends Factory
{
    /**
     * A successful SEO Suggestion asked from the command line.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'feature' => AiFeature::SeoSuggestion,
            'section' => 'news',
            'locales' => ['it'],
            'driver' => 'opencode',
            'model' => $this->faker->word(),
            'input_tokens' => $this->faker->numberBetween(100, 2000),
            'output_tokens' => $this->faker->numberBetween(10, 500),
            'status' => AiGeneration::SUCCESS,
            'error_kind' => null,
            'duration_ms' => $this->faker->numberBetween(200, 5000),
            'output' => ['verdict' => 'ok', 'reason' => '', 'options' => []],
        ];
    }

    public function failed(): static
    {
        return $this->state([
            'status' => AiGeneration::FAILED,
            'error_kind' => 'RequestException',
            'input_tokens' => 0,
            'output_tokens' => 0,
            'output' => null,
        ]);
    }
}
