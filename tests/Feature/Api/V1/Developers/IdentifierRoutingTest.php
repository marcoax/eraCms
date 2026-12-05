<?php

namespace Tests\Feature\Api\V1\Developers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * R03. Content types resolve by numeric primary key, so the controllers
 * type-hint `int $id`. The route constraint is what keeps a non-numeric segment
 * from reaching PHP as a TypeError and turning a 404 into a 500.
 */
class IdentifierRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function jsonApiResources(): array
    {
        return [
            'news' => ['news'],
            'faqs' => ['faqs'],
            'articles' => ['articles'],
            'projects' => ['projects'],
            'product' => ['product'],
        ];
    }

    #[Test]
    #[DataProvider('jsonApiResources')]
    public function a_non_numeric_identifier_is_not_found_rather_than_an_error(string $resource): void
    {
        $this->getJson("/api/v1/{$resource}/abc")->assertStatus(404);
    }

    #[Test]
    #[DataProvider('jsonApiResources')]
    public function an_unknown_numeric_identifier_is_not_found(string $resource): void
    {
        $this->getJson("/api/v1/{$resource}/999999")->assertStatus(404);
    }
}
