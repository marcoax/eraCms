<?php

namespace Tests\Feature\Api\V1;

use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApiLocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
        News::factory()->create(['is_active' => 1, 'published_at' => now()->subDay()]);
    }

    /**
     * @return array<string, array{0: ?string, 1: string}>
     */
    public static function acceptLanguageHeaders(): array
    {
        return [
            'exact tag' => ['it', 'it'],
            'region subtag' => ['it-IT', 'it'],
            'browser default list' => ['it,en;q=0.9', 'it'],
            'english preferred by q-value' => ['en-US,en;q=0.9,it;q=0.8', 'en'],
            'unsupported language' => ['fr', 'en'],
            'no header' => [null, 'en'],
        ];
    }

    #[Test]
    #[DataProvider('acceptLanguageHeaders')]
    public function it_negotiates_the_locale_from_the_accept_language_header(?string $header, string $expected): void
    {
        $headers = $header === null ? [] : ['Accept-Language' => $header];

        $response = $this->getJson('/api/v1/news', $headers);

        $response->assertStatus(200);
        $response->assertHeader('Content-Language', $expected);
        $this->assertSame($expected, app()->getLocale());
    }

    #[Test]
    public function unsupported_languages_use_the_configured_fallback_locale(): void
    {
        config([
            'app.locale' => 'it',
            'app.locales' => ['en' => 'English', 'it' => 'Italiano'],
        ]);

        $response = $this->getJson('/api/v1/news', ['Accept-Language' => 'fr']);

        $response->assertStatus(200);
        $response->assertHeader('Content-Language', 'it');
        $this->assertSame('it', app()->getLocale());
    }

    #[Test]
    public function the_negotiated_locale_selects_the_translated_content(): void
    {
        $news = News::first();
        $italianTranslation = $news->translateOrNew('it');
        $italianTranslation->title = 'Titolo italiano';
        $italianTranslation->created_by = 1;
        $italianTranslation->update_by = 1;
        $news->save();

        $italian = $this->getJson("/api/v1/news/{$news->id}", ['Accept-Language' => 'it-IT']);

        $italian->assertHeader('Content-Language', 'it');
        $italian->assertSee('Titolo italiano');
    }
}
