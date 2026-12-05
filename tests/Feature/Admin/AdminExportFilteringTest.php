<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Example;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminExportFilteringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['eraCms.admin.list.section.examples.roles' => ['su', 'admin']]);
    }

    #[Test]
    public function the_export_contains_only_the_rows_matching_the_list_filter(): void
    {
        $this->createArticle('Alpha report');
        $this->createArticle('Beta report');

        $csv = $this->exportCsv(['title' => 'Alpha']);

        $this->assertStringContainsString('Alpha report', $csv);
        $this->assertStringNotContainsString('Beta report', $csv);
    }

    #[Test]
    public function a_direct_export_ignores_a_reserved_date_range_bound(): void
    {
        config([
            'eraCms.admin.list.section.articles.field_searchable.from_date' => ['type' => 'date_range', 'field' => 'articles.created_at'],
            'eraCms.admin.list.section.articles.field_searchable.to_date' => ['type' => 'date_range', 'field' => 'articles.created_at', 'roles' => ['su']],
        ]);
        foreach (['2026-01-05' => 'Selected day', '2026-01-07' => 'Another day'] as $day => $title) {
            $this->createArticle($title)->forceFill(['created_at' => $day.' 12:00:00'])->save();
        }

        $csv = $this->exportCsv(['from_date' => '05-01-2026', 'to_date' => '07-01-2026']);

        $this->assertStringContainsString('Selected day', $csv);
        $this->assertStringNotContainsString('Another day', $csv);
    }

    #[Test]
    public function the_export_follows_the_list_ordering(): void
    {
        $this->createArticle('Alpha report', 2);
        $this->createArticle('Beta report', 1);

        $csv = $this->exportCsv(['orderBy' => 'sort', 'orderType' => 'desc']);

        $rows = array_map(fn (string $line): array => str_getcsv($line, ',', '"', ''),
            explode("\n", trim(str_replace(["\xEF\xBB\xBF", "\r"], '', $csv))));
        array_shift($rows);
        $this->assertSame(['Alpha report', 'Beta report'], array_column($rows, 2));
    }

    #[Test]
    public function the_export_link_carries_a_multi_column_ordering_and_follows_it(): void
    {
        $this->createArticle('Alpha report', 1);
        $this->createArticle('Beta report', 2);
        $this->createArticle('Gamma report', 1);
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 1]));
        $this->actingAs($adminUser, 'admin');
        $ordering = ['orderBy' => ['sort', 'title'], 'orderType' => ['asc', 'desc']];

        $snapshot = $this->getJson(route('admin_list_data', ['section' => 'articles']).'?'.http_build_query($ordering))->assertOk();
        $action = collect($snapshot->json('data.actions'))->firstWhere('key', 'export-csv');
        parse_str(parse_url($action['url'], PHP_URL_QUERY) ?? '', $query);
        $this->assertSame($ordering, $query);

        $csv = $this->get($action['url'])->assertOk()->baseResponse->getFile()->getContent();
        $rows = array_map(fn (string $line): array => str_getcsv($line, ',', '"', ''),
            explode("\n", trim(str_replace(["\xEF\xBB\xBF", "\r"], '', $csv))));
        array_shift($rows);
        $this->assertSame(['Gamma report', 'Alpha report', 'Beta report'], array_column($rows, 2));
    }

    #[Test]
    public function the_export_orders_by_two_translated_columns(): void
    {
        config(['eraCms.admin.list.section.examples.field.slug' => ['type' => 'text', 'field' => 'slug', 'orderable' => true]]);
        foreach ([1 => ['Same', 'zulu'], 2 => ['Same', 'alpha'], 3 => ['Other', 'mike']] as $id => [$title, $slug]) {
            Article::factory()->create(['id' => $id]);
            Example::factory()->create(['id' => $id, 'title' => $title, 'slug' => $slug]);
        }
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 1]));
        $query = http_build_query(['orderBy' => ['title', 'slug'], 'orderType' => ['desc', 'asc']]);

        $csv = $this->actingAs($adminUser, 'admin')
            ->get(route('admin_exportlist', ['section' => 'examples', 'format' => 'csv']).'?'.$query)
            ->assertOk()->baseResponse->getFile()->getContent();

        $rows = array_map(fn (string $line): array => str_getcsv($line, ',', '"', ''),
            explode("\n", trim(str_replace(["\xEF\xBB\xBF", "\r"], '', $csv))));
        array_shift($rows);
        $this->assertSame(['2', '1', '3'], array_column($rows, 0));
    }

    #[Test]
    public function an_unfiltered_export_contains_every_row(): void
    {
        $this->createArticle('Alpha report');
        $this->createArticle('Beta report');

        $csv = $this->exportCsv([]);

        $this->assertStringContainsString('Alpha report', $csv);
        $this->assertStringContainsString('Beta report', $csv);
    }

    #[Test]
    #[TestWith(['csv'])]
    #[TestWith(['xlsx'])]
    public function projected_exports_include_the_whole_authorized_filtered_ordered_snapshot(string $format): void
    {
        $admin = AdminUser::factory()->create(['locale' => 'en']);
        $admin->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 1]));
        $this->actingAs($admin, 'admin');
        config(['eraCms.admin.list.section.examples.field_searchable.sort.roles' => ['su']]);
        foreach (range(1, 9) as $id) {
            Article::factory()->create(['id' => $id, 'title' => 'Joined', 'slug' => 'joined-'.$id]);
            Example::factory()->create(['id' => $id, 'sort' => $id, 'title' => $id === 9 ? 'Other' : '+Match '.$id, 'slug' => '00123'.$id]);
        }
        $query = ['section' => 'examples', 'title' => 'Match', 'sort' => 999, 'orderBy' => 'sort', 'orderType' => 'desc', 'per_page' => 5, 'page' => 2];
        $snapshot = $this->getJson(route('admin_list_data', $query))->assertOk()->assertJsonPath('data.pagination.total', 8);
        $this->assertSame(['3', '2', '1'], array_column($snapshot->json('data.rows'), 'id'));
        $action = collect($snapshot->json('data.actions'))->firstWhere('key', 'export-'.$format);
        parse_str(parse_url($action['url'], PHP_URL_QUERY) ?? '', $query);
        $this->assertSame(['title' => 'Match', 'orderBy' => 'sort', 'orderType' => 'desc'], $query);
        $download = $this->get($action['url'])->assertOk()->baseResponse->getFile();
        if ($format === 'csv') {
            $rows = array_map(fn (string $line): array => str_getcsv($line, ',', '"', ''), explode("\n", trim(str_replace(["\xEF\xBB\xBF", "\r"], '', $download->getContent()))));
            array_shift($rows);
            $this->assertSame(['8', '7', '6', '5', '4', '3', '2', '1'], array_column($rows, 0));
            $this->assertSame("'+Match 8", $rows[0][2]);
            $this->assertSame('001238', $rows[0][3]);
        } else {
            $sheet = IOFactory::load($download->getPathname())->getActiveSheet();
            $this->assertSame([8, 7, 6, 5, 4, 3, 2, 1], array_map(fn (int $row): mixed => $sheet->getCell('A'.$row)->getValue(), range(2, 9)));
            $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('A2')->getDataType());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C2')->getDataType());
            $this->assertSame('+Match 8', $sheet->getCell('C2')->getValue());
            $this->assertSame('001238', $sheet->getCell('D2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('D2')->getDataType());
        }
    }

    /**
     * @param  array<string, string>  $query
     */
    private function exportCsv(array $query): string
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 1]));

        return $this->actingAs($adminUser, 'admin')
            ->get(route('admin_exportlist', ['section' => 'articles', 'format' => 'csv'] + $query))
            ->baseResponse->getFile()->getContent();
    }

    private function createArticle(string $title, int $sort = 1): Article
    {
        $article = Article::factory()->create(['sort' => $sort]);

        foreach (['it', 'en'] as $locale) {
            $article->translateOrNew($locale)->title = $title;
            $article->translateOrNew($locale)->slug = str($title)->slug()->value();
        }

        $article->save();

        return $article;
    }
}
