<?php

namespace Tests\Feature;

use App\Console\Commands\Support\EraAiPlaygroundAgent;
use App\eraCms\Admin\Dictionary\AiFeature;
use App\eraCms\Domain\Admin\SeoSuggestion\SeoSuggestionAgent;
use App\eraCms\Tools\Ai\AiGenerationFailedException;
use App\eraCms\Tools\Ai\AiGenerator;
use App\Models\AdminUser;
use App\Models\AiGeneration;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;
use Throwable;

/**
 * Every call through `AiGenerator` leaves one AI Generation, successful or failed,
 * without its prompt (ADR-0005).
 */
class AiGeneratorTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const OPENCODE_COMPLETIONS = 'https://opencode.ai/inference/openai/v1/chat/completions';

    private const PROMPT = 'Describe the handmade ceramic bowls.';

    protected function setUp(): void
    {
        parent::setUp();

        config(['ai.providers.opencode.key' => 'generator-test-key']);
        config(['ai.providers.opencode.models.text.default' => 'default-model']);
        config(['eraCms.admin.seo_suggestion.provider' => 'opencode']);
        Http::preventStrayRequests();
    }

    #[Test]
    public function a_successful_text_call_records_its_context_usage_and_answer(): void
    {
        Http::fake([self::OPENCODE_COMPLETIONS => Http::response($this->completion('Thrown on the wheel.', 'effective-model'))]);

        app(AiGenerator::class)->generateText(new EraAiPlaygroundAgent('requested-model'), self::PROMPT);

        $generation = AiGeneration::query()->sole();
        $this->assertSame(AiFeature::Playground, $generation->feature);
        $this->assertNull($generation->section);
        $this->assertSame([], $generation->locales);
        $this->assertSame('opencode', $generation->driver);
        $this->assertSame('effective-model', $generation->model);
        $this->assertSame([12, 3], [$generation->input_tokens, $generation->output_tokens]);
        $this->assertSame(AiGeneration::SUCCESS, $generation->status);
        $this->assertNull($generation->error_kind);
        $this->assertGreaterThanOrEqual(0, $generation->duration_ms);
        $this->assertSame(['text' => 'Thrown on the wheel.'], $generation->output);
        $this->assertPromptNotKept();
    }

    #[Test]
    public function a_successful_structured_call_records_the_admin_user_section_locales_and_decoded_answer(): void
    {
        $answer = ['verdict' => 'insufficient', 'reason' => 'Placeholder text.', 'options' => []];
        SeoSuggestionAgent::fake([$answer]);
        $adminUser = AdminUser::factory()->create();
        $this->actingAs($adminUser, 'admin');

        $this->assertSame($answer, app(AiGenerator::class)->generateStructured(new SeoSuggestionAgent('news', 'it'), self::PROMPT));

        $generation = AiGeneration::query()->sole();
        $this->assertSame($adminUser->id, $generation->user_id);
        $this->assertSame(AiFeature::SeoSuggestion, $generation->feature);
        $this->assertSame('news', $generation->section);
        $this->assertSame(['it'], $generation->locales);
        $this->assertSame('default-model', $generation->model);
        $this->assertSame(AiGeneration::SUCCESS, $generation->status);
        $this->assertSame($answer, $generation->output);
        $this->assertPromptNotKept();
    }

    #[Test]
    public function a_failed_call_is_recorded_without_output_and_still_thrown(): void
    {
        Http::fake([self::OPENCODE_COMPLETIONS => Http::response(['error' => ['message' => 'Invalid key']], 401)]);

        try {
            app(AiGenerator::class)->generateText(new EraAiPlaygroundAgent('requested-model'), self::PROMPT);
            $this->fail('A provider failure must still be thrown once recorded.');
        } catch (AiGenerationFailedException $exception) {
            $this->assertSame('InvalidApiKeyException', $exception->sdkErrorKind);
        }

        $generation = AiGeneration::query()->sole();
        $this->assertSame(AiGeneration::FAILED, $generation->status);
        $this->assertSame($exception->sdkErrorKind, $generation->error_kind);
        $this->assertSame('requested-model', $generation->model);
        $this->assertSame([0, 0], [$generation->input_tokens, $generation->output_tokens]);
        $this->assertNull($generation->output);
        $this->assertPromptNotKept();
    }

    #[Test]
    public function a_log_that_cannot_be_written_is_reported_and_the_generation_still_answers(): void
    {
        Exceptions::fake();
        Http::fake([self::OPENCODE_COMPLETIONS => Http::response($this->completion('Thrown on the wheel.', 'effective-model'))]);
        Schema::drop('ai_generations');

        $result = app(AiGenerator::class)->generateText(new EraAiPlaygroundAgent('requested-model'), self::PROMPT);

        $this->assertSame('Thrown on the wheel.', $result->text);
        Exceptions::assertNotReported(QueryException::class);
        Exceptions::assertReported(fn (RuntimeException $reported): bool => $reported->getPrevious() === null
            && str_contains($reported->getMessage(), QueryException::class)
            && ! str_contains($reported->getMessage(), 'Thrown on the wheel.')
            && ! $this->traceArgumentsHold($reported, 'Thrown on the wheel.'));
    }

    /**
     * Whether a frame argument of the trace is a Throwable or a string holding the text, arrays walked.
     */
    private function traceArgumentsHold(Throwable $reported, string $text): bool
    {
        $found = false;
        $arguments = array_map(fn (array $frame): array => $frame['args'] ?? [], $reported->getTrace());

        array_walk_recursive($arguments, function (mixed $argument) use ($text, &$found): void {
            $found = $found || $argument instanceof Throwable || (is_string($argument) && str_contains($argument, $text));
        });

        return $found;
    }

    #[Test]
    public function deleting_the_admin_user_keeps_their_generations_without_a_user(): void
    {
        $generation = AiGeneration::factory()->for(AdminUser::factory(), 'user')->create();

        $generation->user->delete();

        $this->assertNull($generation->fresh()?->user_id);
    }

    private function assertPromptNotKept(): void
    {
        foreach (AiGeneration::query()->toBase()->get() as $row) {
            $this->assertStringNotContainsString(self::PROMPT, (string) json_encode($row));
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
