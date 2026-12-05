<?php

namespace App\eraCms\Tools\Ai;

use App\eraCms\Admin\Dictionary\AiFeature;
use Laravel\Ai\Contracts\Agent;

/**
 * A feature's text agent, with a single provider name for credentials and safe failures.
 * Feature, section and locales are what `AiGenerator` records of each AI Generation (ADR-0005).
 */
interface TextAgent extends Agent
{
    public function provider(): string;

    public function model(): ?string;

    public function feature(): AiFeature;

    public function section(): ?string;

    /**
     * @return list<string>
     */
    public function locales(): array;
}
