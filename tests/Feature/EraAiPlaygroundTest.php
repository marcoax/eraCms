<?php

namespace Tests\Feature;

use App\Console\Commands\Support\EraAiPlaygroundAgent;
use App\eraCms\Tools\Ai\AiGenerationFailedException;
use App\eraCms\Tools\Ai\AiGenerator;
use App\eraCms\Tools\Ai\TextGenerationResult;
use App\Models\AiGeneration;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class EraAiPlaygroundTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ai.providers.opencode.key' => 'playground-test-key']);
        Http::preventStrayRequests();
    }

    public function test_interactive_prompts_can_change_model_and_do_not_share_history(): void
    {
        Http::fake([
            'https://opencode.ai/inference/openai/v1/chat/completions' => Http::sequence()
                ->push($this->completion('First answer.', 'kimi-k2.6'))
                ->push($this->completion('Second answer.', 'glm-5.3')),
        ]);

        $this->artisan('eracms:ai-playground')
            ->expectsQuestion('Model', 'kimi-k2.6')
            ->expectsQuestion('Prompt', 'First question')
            ->expectsOutput('First answer.')
            ->expectsConfirmation('Try another prompt?', 'yes')
            ->expectsQuestion('Model', 'glm-5.3')
            ->expectsQuestion('Prompt', 'Second question')
            ->expectsOutput('Second answer.')
            ->expectsConfirmation('Try another prompt?', 'no')
            ->assertSuccessful();

        $requests = Http::recorded()->map(fn (array $record): Request => $record[0]);
        $this->assertSame(['kimi-k2.6', 'glm-5.3'], $requests->map(fn (Request $request): string => $request['model'])->all());
        $this->assertSame(['First question', 'Second question'], $requests->map(
            fn (Request $request): string => collect($request['messages'])->where('role', 'user')->sole()['content']
        )->all());
    }

    public function test_single_prompt_uses_configured_default_and_displays_usage(): void
    {
        config(['ai.providers.opencode.models.text.default' => 'configured-model']);
        Http::fake([
            'https://opencode.ai/inference/openai/v1/chat/completions' => Http::response($this->completion('Hello.', 'effective-model')),
        ]);

        $this->artisan('eracms:ai-playground', ['--prompt' => 'Say hello.', '--no-interaction' => true])
            ->expectsOutput('Hello.')
            ->expectsOutput('Response model: effective-model')
            ->expectsOutputToContain('Elapsed seconds:')
            ->expectsOutput('Input tokens (SDK): 12')
            ->expectsOutput('Output tokens (SDK): 3')
            ->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => $request['model'] === 'configured-model'
            && $request->hasHeader('Authorization', 'Bearer playground-test-key'));
    }

    public function test_each_prompt_is_recorded_as_a_playground_generation_without_a_user(): void
    {
        Http::fake([
            'https://opencode.ai/inference/openai/v1/chat/completions' => Http::response($this->completion('Hello.', 'effective-model')),
        ]);

        $this->artisan('eracms:ai-playground', ['--prompt' => 'Say hello.'])->assertSuccessful();

        $generation = AiGeneration::query()->sole();
        $this->assertNull($generation->user_id);
        $this->assertSame(['playground', null, []], [$generation->feature->value, $generation->section, $generation->locales]);
    }

    public function test_explicit_model_overrides_default_for_a_single_prompt(): void
    {
        Http::fake([
            'https://opencode.ai/inference/openai/v1/chat/completions' => Http::response($this->completion('Hello.', 'glm-5.3')),
        ]);

        $this->artisan('eracms:ai-playground', ['--prompt' => 'Say hello.', '--model' => 'glm-5.3'])
            ->expectsOutput('Hello.')
            ->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => $request['model'] === 'glm-5.3');
    }

    public function test_missing_key_stops_before_sending_a_request(): void
    {
        config(['ai.providers.opencode.key' => '']);

        $this->artisan('eracms:ai-playground', ['--prompt' => 'Hello'])
            ->expectsOutputToContain('Set OPENCODE_API_KEY')
            ->assertFailed();

        Http::assertNothingSent();
    }

    public function test_blank_input_does_not_send_requests(): void
    {
        foreach ([['--prompt' => '  '], ['--prompt' => 'Hello', '--model' => ' '], ['--no-interaction' => true]] as $options) {
            $this->artisan('eracms:ai-playground', $options)
                ->expectsOutputToContain('Model and prompt must not be empty.')
                ->assertFailed();
        }

        Http::assertNothingSent();
    }

    public function test_provider_errors_do_not_expose_response_body_or_credentials(): void
    {
        Http::fake([
            'https://opencode.ai/inference/openai/v1/chat/completions' => Http::response([
                'error' => ['message' => 'Invalid playground-test-key'],
            ], 401),
        ]);

        $this->artisan('eracms:ai-playground', ['--prompt' => 'Hello'])
            ->expectsOutput('OpenCode request failed (InvalidApiKeyException). Check your key, credits, model and connection.')
            ->doesntExpectOutputToContain('playground-test-key')
            ->assertFailed();

        Http::assertSentCount(1);
    }

    public function test_connection_failure_returns_an_actionable_error(): void
    {
        Http::fake([
            'https://opencode.ai/inference/openai/v1/chat/completions' => Http::failedConnection(),
        ]);

        $this->artisan('eracms:ai-playground', ['--prompt' => 'Hello'])
            ->expectsOutput('OpenCode request failed (ProviderConnectionException). Check your key, credits, model and connection.')
            ->assertFailed();
    }

    public function test_command_uses_boundary_credentials_and_text_result_with_model_fallback_and_zero_usage(): void
    {
        config(['ai.providers.opencode.key' => null]);
        $this->mock(AiGenerator::class, function (MockInterface $mock): void {
            $mock->shouldReceive('hasCredentials')->once()->with('opencode')->andReturnTrue();
            $mock->shouldReceive('generateText')->once()
                ->with(Mockery::on(fn (EraAiPlaygroundAgent $agent): bool => $agent->model() === 'requested-model'), 'Hello')
                ->andReturn(new TextGenerationResult('<info>Raw answer</info>', null, 0, 0));
        });

        $this->artisan('eracms:ai-playground', ['--prompt' => 'Hello', '--model' => 'requested-model'])
            ->expectsOutput('<info>Raw answer</info>')
            ->expectsOutput('Response model: requested-model')
            ->expectsOutput('Input tokens (SDK): 0')
            ->expectsOutput('Output tokens (SDK): 0')
            ->expectsOutput('Token counts are reported by the SDK; zero may mean usage was not supplied.')
            ->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_text_boundary_discards_provider_error_body_and_exception_chain(): void
    {
        Http::fake([
            'https://opencode.ai/inference/openai/v1/chat/completions' => Http::response([
                'error' => ['type' => 'invalid_request_error', 'code' => 'invalid_api_key', 'message' => 'Invalid playground-test-key'],
            ], 401),
        ]);

        try {
            app(AiGenerator::class)->generateText(new EraAiPlaygroundAgent('test-model'), 'Hello');
            $this->fail('The provider failure must cross the application exception boundary.');
        } catch (AiGenerationFailedException $exception) {
            $this->assertSame('InvalidApiKeyException', $exception->sdkErrorKind);
            $this->assertNull($exception->getPrevious());
            $this->assertSame('The [opencode] AI provider failed: InvalidApiKeyException.', $exception->getMessage());
            $this->assertSame([
                'provider' => 'opencode', 'status' => 401,
                'error_type' => 'invalid_request_error', 'error_code' => 'invalid_api_key',
            ], $exception->context());
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function completion(string $text, string $model): array
    {
        return [
            'model' => $model,
            'choices' => [[
                'message' => ['role' => 'assistant', 'content' => $text],
                'finish_reason' => 'stop',
            ]],
            'usage' => ['prompt_tokens' => 12, 'completion_tokens' => 3, 'total_tokens' => 15],
        ];
    }
}
