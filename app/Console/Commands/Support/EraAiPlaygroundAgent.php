<?php

namespace App\Console\Commands\Support;

use App\eraCms\Admin\Dictionary\AiFeature;
use App\eraCms\Tools\Ai\TextAgent;
use Laravel\Ai\Promptable;

/**
 * One independent playground prompt using the model selected for this turn; no history or tools.
 */
class EraAiPlaygroundAgent implements TextAgent
{
    use Promptable;

    public function __construct(private readonly string $requestedModel) {}

    /**
     * Empty instructions preserve the playground's free-form prompt behavior.
     */
    public function instructions(): string
    {
        return '';
    }

    public function provider(): string
    {
        return 'opencode';
    }

    public function model(): string
    {
        return $this->requestedModel;
    }

    public function feature(): AiFeature
    {
        return AiFeature::Playground;
    }

    /**
     * The playground belongs to no Admin Section.
     */
    public function section(): ?string
    {
        return null;
    }

    /**
     * A free-form prompt is for no locale.
     *
     * @return list<string>
     */
    public function locales(): array
    {
        return [];
    }
}
