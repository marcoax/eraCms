<?php

namespace Tests\Feature\Api\V1\Developers;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TagJsonApiContractTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function index_returns_tags_as_json_api_resources(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $tag = Tag::factory()->create(['title' => 'Example', 'slug' => 'example']);

        $response = $this->getJson(route('developer.tags.relation'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('data.0.type', 'tags');
        $response->assertJsonPath('data.0.id', (string) $tag->id);
        $response->assertJsonPath('data.0.attributes.title', 'Example');
        $response->assertJsonPath('data.0.attributes.slug', 'example');
    }
}
