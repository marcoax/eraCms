<?php

namespace App\eraCms\Tools\Ai;

use App\eraCms\Admin\Dictionary\AiFeature;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;

/**
 * An agent of one feature, answering against its schema. The provider is a single name of
 * `config/ai.php`: `AiGenerator` needs it to check the credentials and to report a failure.
 * Feature, section and locales are what `AiGenerator` records of each AI Generation (ADR-0005).
 */
interface StructuredAgent extends Agent, HasStructuredOutput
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
