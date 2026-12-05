<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

use function Laravel\Ai\agent;

class OpenCodeProviderTest extends TestCase
{
    public function test_prompt_sends_the_requested_model_and_bearer_key_to_opencode(): void
    {
        config(['ai.providers.opencode.key' => 'opencode-test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'https://opencode.ai/inference/openai/v1/chat/completions' => Http::response([
                'model' => 'glm-5.3',
                'choices' => [[
                    'message' => ['role' => 'assistant', 'content' => 'Hello.'],
                    'finish_reason' => 'stop',
                ]],
            ]),
        ]);

        agent()->prompt('Say hello.', provider: 'opencode', model: 'glm-5.3');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://opencode.ai/inference/openai/v1/chat/completions'
            && $request->hasHeader('Authorization', 'Bearer opencode-test-key')
            && $request['model'] === 'glm-5.3');
    }
}
