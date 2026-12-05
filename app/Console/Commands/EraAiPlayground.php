<?php

namespace App\Console\Commands;

use App\Console\Commands\Support\EraAiPlaygroundAgent;
use App\eraCms\Tools\Ai\AiGenerationFailedException;
use App\eraCms\Tools\Ai\AiGenerator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Symfony\Component\Console\Output\OutputInterface;

#[Signature('eracms:ai-playground
    {--model= : Override OPENCODE_TEXT_MODEL for this run}
    {--prompt= : Send one prompt and exit}')]
#[Description('Experiment with OpenCode prompts, models and token usage')]
class EraAiPlayground extends Command
{
    /**
     * Run independent OpenCode prompts without storing a conversation or changing configuration.
     */
    public function handle(AiGenerator $generator): int
    {
        if (! $generator->hasCredentials('opencode')) {
            $this->error('Set OPENCODE_API_KEY in .env before using the playground. If configuration is cached, run php artisan config:clear.');

            return self::FAILURE;
        }

        $interactive = $this->option('prompt') === null && $this->input->isInteractive();
        $model = trim((string) ($this->option('model') ?? config('ai.providers.opencode.models.text.default')));

        $this->info('OpenCode AI playground');
        $this->line('Each prompt is independent: previous messages are not sent. Requests use your OpenCode credits.');

        do {
            if ($interactive && $this->option('model') === null) {
                $model = trim((string) $this->ask('Model', $model));
            }

            $prompt = trim((string) ($interactive ? $this->ask('Prompt') : $this->option('prompt')));

            if ($model === '' || $prompt === '') {
                $this->error('Model and prompt must not be empty. Use --prompt="Your question" for non-interactive runs.');

                return self::FAILURE;
            }

            $this->line('Provider: opencode | Requested model: '.$model);
            $this->comment('Sending prompt...');
            $startedAt = microtime(true);

            try {
                $response = $generator->generateText(new EraAiPlaygroundAgent($model), $prompt);
            } catch (AiGenerationFailedException $exception) {
                $this->error('OpenCode request failed ('.$exception->sdkErrorKind.'). Check your key, credits, model and connection.');

                return self::FAILURE;
            }

            $this->newLine();
            $this->info('Response');
            $this->output->writeln($response->text, OutputInterface::OUTPUT_RAW);
            $this->newLine();
            $this->line('Response model: '.($response->model ?? $model));
            $this->line('Elapsed seconds: '.number_format(microtime(true) - $startedAt, 2));
            $this->line('Input tokens (SDK): '.$response->inputTokens);
            $this->line('Output tokens (SDK): '.$response->outputTokens);
            $this->line('Token counts are reported by the SDK; zero may mean usage was not supplied.');
        } while ($interactive && $this->confirm('Try another prompt?'));

        return self::SUCCESS;
    }
}
