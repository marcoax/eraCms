<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminExportResponseTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_csv_download_carries_the_dated_filename_and_the_csv_content_type(): void
    {
        $this->createArticle('Regular title');

        $response = $this->export('csv');

        $response->assertOk();
        $response->assertDownload('articles-'.date('Y-m-d').'.csv');
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
    }

    #[Test]
    public function the_xlsx_download_carries_the_dated_filename_and_the_spreadsheet_content_type(): void
    {
        $this->createArticle('Regular title');

        $response = $this->export('xlsx');

        $response->assertOk();
        $response->assertDownload('articles-'.date('Y-m-d').'.xlsx');
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('Content-Type')
        );
    }

    #[Test]
    public function the_csv_starts_with_the_configured_headings(): void
    {
        $this->createArticle('Regular title');

        $lines = $this->csvLines();

        $this->assertSame('"id","parent","Title","Slug","Sort"', $lines[0]);
    }

    #[Test]
    public function the_csv_contains_one_mapped_row_per_record(): void
    {
        $article = $this->createArticle('Regular title', 'regular-title', 7);

        $lines = $this->csvLines();

        $this->assertCount(2, $lines);
        $this->assertSame('"'.$article->id.'","","Regular title","regular-title","7"', $lines[1]);
    }

    /**
     * @return list<string>
     */
    private function csvLines(): array
    {
        $content = $this->export('csv')->baseResponse->getFile()->getContent();
        $content = str_replace(["\xEF\xBB\xBF", "\r"], '', $content);

        return array_values(array_filter(explode("\n", $content), fn ($line) => $line !== ''));
    }

    /**
     * The `articles` section joins the Italian translations, while the mapper
     * reads the attributes in the administrator's locale — so a row only shows
     * up, and only shows the expected values, when both exist.
     */
    private function createArticle(string $title, string $slug = 'regular-title', int $sort = 1): Article
    {
        $article = Article::factory()->create(['sort' => $sort]);

        foreach (['it', 'en'] as $locale) {
            $article->translateOrNew($locale)->title = $title;
            $article->translateOrNew($locale)->slug = $slug;
        }

        $article->save();

        return $article;
    }

    private function export(string $format): TestResponse
    {
        return $this->actingAs($this->authorizedAdminUser(), 'admin')
            ->get(route('admin_exportlist', ['section' => 'articles', 'format' => $format]));
    }

    private function authorizedAdminUser(): AdminUser
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 1]));

        return $adminUser;
    }
}
