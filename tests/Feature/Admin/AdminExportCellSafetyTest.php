<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\Exports\ExportDataMapper;
use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminExportCellSafetyTest extends TestCase
{
    use RefreshDatabase;

    private ?AdminUser $adminUser = null;

    /**
     * @return array<string, array{string}>
     */
    public static function formulaProvider(): array
    {
        return [
            'equals' => ['=1+1'],
            'plus' => ['+1+1'],
            'minus' => ['-1+1'],
            'at' => ['@SUM(A1)'],
            'negative integer text' => ['-15'],
            'negative decimal text' => ['-0.5'],
            'positive signed integer text' => ['+15'],
        ];
    }

    #[Test]
    #[DataProvider('formulaProvider')]
    public function a_formula_is_prefixed_in_the_csv(string $title): void
    {
        $this->createArticle($title);

        $this->assertStringContainsString('"\''.$title.'"', $this->csvContent());
    }

    #[Test]
    #[DataProvider('formulaProvider')]
    public function a_formula_is_written_as_an_inert_string_cell_in_the_xlsx(string $title): void
    {
        $this->createArticle($title);

        $cell = $this->xlsxTitleCell();

        $this->assertSame(DataType::TYPE_STRING, $cell['type']);
        $this->assertSame($title, $cell['value']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function harmlessProvider(): array
    {
        return [
            'plain text' => ['Regular title'],
        ];
    }

    #[Test]
    #[DataProvider('harmlessProvider')]
    public function a_harmless_value_is_not_prefixed_in_the_csv(string $title): void
    {
        $this->createArticle($title);

        $this->assertStringContainsString('"'.$title.'"', $this->csvContent());
        $this->assertStringNotContainsString("'".$title, $this->csvContent());
    }

    #[Test]
    public function a_negative_number_stays_a_number_in_the_xlsx(): void
    {
        $article = $this->createArticle('Regular title', -15);
        $fields = config('eraCms.admin.list.section.articles.field_exportable');

        $this->assertSame(-15, (new ExportDataMapper($fields))->transformData($article)[0]);

        $cell = $this->xlsxCell('A2');

        $this->assertSame(-15, $cell['value']);
        $this->assertSame(DataType::TYPE_NUMERIC, $cell['type']);
    }

    private function csvContent(): string
    {
        return $this->downloadedFile('csv');
    }

    /**
     * @return array{type: string, value: mixed}
     */
    private function xlsxTitleCell(): array
    {
        return $this->xlsxCell('C2');
    }

    /**
     * @return array{type: string, value: mixed}
     */
    private function xlsxCell(string $coordinate): array
    {
        $path = tempnam(sys_get_temp_dir(), 'export');

        try {
            file_put_contents($path, $this->downloadedFile('xlsx'));
            $sheet = IOFactory::load($path)->getActiveSheet();
            $cell = $sheet->getCell($coordinate);

            return ['type' => $cell->getDataType(), 'value' => $cell->getValue()];
        } finally {
            @unlink($path);
        }
    }

    private function downloadedFile(string $format): string
    {
        return $this->actingAs($this->adminUser(), 'admin')
            ->get(route('admin_exportlist', ['section' => 'articles', 'format' => $format]))
            ->baseResponse->getFile()->getContent();
    }

    private function adminUser(): AdminUser
    {
        return $this->adminUser ??= tap(AdminUser::factory()->create(['locale' => 'en']), function (AdminUser $adminUser) {
            $adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 1]));
        });
    }

    private function createArticle(string $title, ?int $id = null): Article
    {
        $article = Article::factory()->create(array_filter([
            'id' => $id,
            'sort' => 1,
        ], fn (mixed $value): bool => $value !== null));

        foreach (['it', 'en'] as $locale) {
            $article->translateOrNew($locale)->title = $title;
            $article->translateOrNew($locale)->slug = 'safety';
        }

        $article->save();

        return $article;
    }
}
