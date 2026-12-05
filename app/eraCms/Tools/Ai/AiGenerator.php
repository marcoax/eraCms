<?php

namespace App\eraCms\Tools\Ai;

use App\Models\AiGeneration;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Auth;
use Laravel\Ai\Exceptions\AiException;
use Laravel\Ai\Responses\AgentResponse;
use Laravel\Ai\Responses\StructuredAgentResponse;
use RuntimeException;
use Throwable;

/**
 * The boundary between application features and the Laravel AI SDK (ADR-0004): it checks
 * the credentials and turns the SDK failures into `AiGenerationFailedException`. What a
 * feature sends — instructions, schema, provider, model, timeout — lives on its agent.
 * Every call, successful or failed, is recorded as an AI Generation, never its prompt (ADR-0005).
 */
class AiGenerator
{
    public function hasCredentials(string $provider): bool
    {
        return filled(config('ai.providers.'.$provider.'.key'));
    }

    /**
     * Send an independent text prompt, preserving raw text and usage without SDK objects.
     *
     * @throws AiGenerationFailedException When the provider refuses, fails or times out.
     */
    public function generateText(TextAgent $agent, string $prompt): TextGenerationResult
    {
        $startedAt = hrtime(true);

        try {
            $response = $agent->prompt($prompt);
        } catch (AiException|HttpClientException $exception) {
            throw $this->failed($agent, $startedAt, $exception);
        }

        $this->record($agent, $startedAt, $response, ['text' => $response->text]);

        return new TextGenerationResult(
            $response->text,
            $response->meta->model,
            $response->usage->inputTokens,
            $response->usage->outputTokens,
        );
    }

    /**
     * Send one prompt to the agent and return its answer decoded against the agent's
     * schema; an answer the SDK could not decode comes back as an empty array.
     *
     * @return array<mixed>
     *
     * @throws AiGenerationFailedException When the provider refuses, fails or times out.
     */
    public function generateStructured(StructuredAgent $agent, string $prompt): array
    {
        $startedAt = hrtime(true);

        try {
            /** @var StructuredAgentResponse $response A structured agent always answers with one. */
            $response = $agent->prompt($prompt);
        } catch (AiException|HttpClientException $exception) {
            throw $this->failed($agent, $startedAt, $exception);
        }

        $this->record($agent, $startedAt, $response, $response->structured);

        return $response->structured;
    }

    /**
     * The safe failure of the SDK exception, recorded before it is thrown.
     */
    private function failed(TextAgent|StructuredAgent $agent, int $startedAt, AiException|HttpClientException $exception): AiGenerationFailedException
    {
        $failure = AiGenerationFailedException::fromSdk($agent->provider(), $exception);

        $this->record($agent, $startedAt, failure: $failure);

        return $failure;
    }

    /**
     * Write the AI Generation of one call. A failed write is reported without its bindings and never fails the generation.
     *
     * @param  array<mixed>|null  $output  The decoded answer, or `{"text": …}` for a text agent.
     */
    private function record(
        TextAgent|StructuredAgent $agent,
        int $startedAt,
        ?AgentResponse $response = null,
        ?array $output = null,
        ?AiGenerationFailedException $failure = null,
    ): void {
        try {
            AiGeneration::query()->create([
                'user_id' => Auth::guard('admin')->id(),
                'feature' => $agent->feature(),
                'section' => $agent->section(),
                'locales' => $agent->locales(),
                'driver' => $agent->provider(),
                'model' => $response?->meta->model ?? $agent->model(),
                'input_tokens' => $response?->usage->inputTokens ?? 0,
                'output_tokens' => $response?->usage->outputTokens ?? 0,
                'status' => $failure === null ? AiGeneration::SUCCESS : AiGeneration::FAILED,
                'error_kind' => $failure?->sdkErrorKind,
                'duration_ms' => intdiv(hrtime(true) - $startedAt, 1_000_000),
                'output' => $output,
            ]);
        } catch (Throwable $exception) {
            $sqlState = $exception instanceof QueryException ? (string) $exception->getCode() : null;

            report(self::logWriteFailure($exception::class, $sqlState));
        }
    }

    /**
     * Describe a failed log write by its exception class and SQLSTATE only. The trace is captured
     * without arguments: the calling frames hold the output, and the bindings would follow it.
     */
    private static function logWriteFailure(string $exceptionClass, ?string $sqlState): RuntimeException
    {
        $detail = $sqlState === null ? '' : ' (SQLSTATE '.$sqlState.')';
        $ignoreArgs = ini_set('zend.exception_ignore_args', '1');

        try {
            return new RuntimeException('The AI Generation could not be recorded: '.$exceptionClass.$detail.'.');
        } finally {
            ini_set('zend.exception_ignore_args', (string) $ignoreArgs);
        }
    }
}
