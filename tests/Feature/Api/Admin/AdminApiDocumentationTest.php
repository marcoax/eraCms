<?php

namespace Tests\Feature\Api\Admin;

use App\Models\AdminUser;
use App\Models\News;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Fixtures\AdminApiNews;
use Tests\TestCase;

class AdminApiDocumentationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestWith(['/api/admin/v1/openapi.json'])]
    #[TestWith(['/api/admin/v1/postman.json'])]
    public function the_documentation_needs_an_operator_token(string $url): void
    {
        $this->getJson($url)->assertUnauthorized()->assertJsonPath('errors.0.status', '401');
    }

    #[Test]
    public function an_admin_is_documented_only_the_sections_fields_filters_and_sorts_the_api_serves_them(): void
    {
        $this->restrictNewsAndTags();
        $draft = News::factory()->create(['is_active' => 0]);
        $this->authenticate('admin');

        $response = $this->getJson('/api/admin/v1/openapi.json')->assertOk();

        $document = $response->json();
        $this->assertArrayHasKey('/news/{id}', $document['paths']);
        foreach (['/tags', '/tags/{id}', '/settings', '/adminusers'] as $path) {
            $this->assertArrayNotHasKey($path, $document['paths']);
        }
        $this->assertNotContains('tags', array_column($document['tags'], 'name'));
        $this->assertArrayNotHasKey('tags', $document['components']['schemas']);

        $news = $document['components']['schemas']['news']['properties'];
        $attributes = $news['attributes']['properties'];
        $this->assertSame(
            array_keys($this->getJson('/api/admin/v1/news/'.$draft->id)->assertOk()->json('data.attributes')),
            array_keys($attributes),
        );
        foreach (['subtitle', 'description', 'seo_title', 'doc', 'abstract', 'image_media_id', 'tag', 'updated_at'] as $key) {
            $this->assertArrayNotHasKey($key, $attributes);
        }
        $this->assertArrayNotHasKey('relationships', $news);
        $this->assertSame(['type' => ['string', 'null'], 'format' => 'date'], $attributes['published_at']);
        $this->assertSame(['type' => 'boolean'], $attributes['is_active']);
        $this->assertSame(['type' => ['string', 'null'], 'format' => 'date-time'], $attributes['created_at']);
        $this->assertStringContainsString('"link":{}', $response->getContent());

        $index = $this->parameters($document['paths']['/news']['get']);
        $this->assertArrayHasKey('filter[from_date]', $index);
        $this->assertArrayNotHasKey('filter[title]', $index);
        $this->assertArrayNotHasKey('filter[subtitle]', $index);
        $this->assertArrayNotHasKey('include', $index);
        $this->assertSame('Comma-separated aliases, `-` for descending. Aliases: title, slug, is_active, sort, created_at.', $index['sort']['description']);
        $this->assertStringContainsString('only the sections', $document['info']['description']);
        $this->assertStringContainsString('may vary per record', $document['components']['schemas']['news']['description']);
    }

    #[Test]
    public function a_super_user_is_documented_what_the_section_roles_and_field_roles_reserve_to_them(): void
    {
        $this->restrictNewsAndTags();
        $this->authenticate('su');

        $document = $this->getJson('/api/admin/v1/openapi.json')->assertOk()->json();

        $this->assertArrayHasKey('/tags/{id}', $document['paths']);
        $this->assertArrayNotHasKey('/settings', $document['paths']);
        $news = $document['components']['schemas']['news']['properties'];
        $this->assertArrayHasKey('description', $news['attributes']['properties']);
        $this->assertArrayNotHasKey('seo_title', $news['attributes']['properties']);
        $this->assertArrayHasKey('tags', $news['relationships']['properties']);
        $index = $this->parameters($document['paths']['/news']['get']);
        $this->assertArrayHasKey('filter[title]', $index);
        $this->assertSame('Comma-separated aliases, `-` for descending. Aliases: published_at, title, slug, is_active, sort, created_at.', $index['sort']['description']);
        $this->assertStringContainsString('tags', $index['include']['description']);
    }

    #[Test]
    public function a_search_field_of_unknown_type_is_left_out_of_the_document_instead_of_breaking_it(): void
    {
        config(['eraCms.admin.list.section.news.field_searchable' => [
            'title' => ['type' => 'text', 'label' => 'title', 'field' => 'title'],
            'unused' => ['type' => 'unknown', 'label' => 'unused', 'field' => 'video'],
        ]]);
        $this->authenticate('su');

        $document = $this->getJson('/api/admin/v1/openapi.json')->assertOk()->json();

        $index = $this->parameters($document['paths']['/news']['get']);
        $this->assertArrayHasKey('filter[title]', $index);
        $this->assertArrayNotHasKey('filter[unused]', $index);
    }

    /**
     * Every configured section, the dynamic fieldspecs included, is described on an empty record.
     */
    #[Test]
    public function the_document_of_every_section_is_a_well_formed_openapi_3_1_document(): void
    {
        $this->authenticate('su');

        $document = $this->getJson('/api/admin/v1/openapi.json')->assertOk()->assertHeader('Content-Type', 'application/json')->json();

        $this->assertMatchesRegularExpression('/^3\.1\.\d+$/', $document['openapi']);
        $this->assertIsString($document['info']['title']);
        $this->assertSame('v1', $document['info']['version']);
        $this->assertSame(url('api/admin/v1'), $document['servers'][0]['url']);
        $this->assertSame(['type' => 'http', 'scheme' => 'bearer'], array_intersect_key(
            $document['components']['securitySchemes']['bearerAuth'], ['type' => 0, 'scheme' => 0],
        ));
        $this->assertSame([['bearerAuth' => []]], $document['security']);
        $this->assertGreaterThan(20, count($document['paths']));
        $this->assertSame([], $this->openApiViolations($document));
    }

    #[Test]
    public function the_postman_collection_converts_the_operator_document_with_base_url_and_token_variables(): void
    {
        $this->restrictNewsAndTags();
        $this->authenticate('admin');
        $document = $this->getJson('/api/admin/v1/openapi.json')->assertOk()->json();

        $collection = $this->getJson('/api/admin/v1/postman.json')->assertOk()->json();

        $this->assertSame('https://schema.getpostman.com/json/collection/v2.1.0/collection.json', $collection['info']['schema']);
        $this->assertSame(['base_url' => url('api/admin/v1'), 'token' => ''], array_column($collection['variable'], 'value', 'key'));
        $this->assertSame(['type' => 'bearer', 'bearer' => [['key' => 'token', 'value' => '{{token}}', 'type' => 'string']]], $collection['auth']);
        $this->assertSame(array_column($document['tags'], 'name'), array_column($collection['item'], 'name'));
        $requests = array_column(collect($collection['item'])->firstWhere('name', 'news')['item'], 'request');
        $this->assertSame(['{{base_url}}/news', '{{base_url}}/news/:id'], array_column(array_column($requests, 'url'), 'raw'));
        $this->assertSame([['key' => 'id', 'value' => '', 'description' => '']], $requests[1]['url']['variable']);
        $filters = collect($requests[0]['url']['query'])->keyBy('key');
        $this->assertTrue($filters['filter[from_date]']['disabled']);
        $this->assertFalse($filters->has('filter[title]'));
    }

    /**
     * Tags reserved to super users; on news, `description` and `tag` are reserved by the
     * fixture's field roles, `seo_title` by `api_hidden`, the `title` filter and the `published_at` sort by their roles.
     */
    private function restrictNewsAndTags(): void
    {
        $this->app->bind(News::class, AdminApiNews::class);
        config([
            'eraCms.admin.list.section.tags.roles' => ['su'],
            'eraCms.admin.list.section.news.api_hidden' => ['seo_title'],
            'eraCms.admin.list.section.news.field_searchable.title.roles' => ['su'],
            'eraCms.admin.list.section.news.field_searchable.subtitle' => ['type' => 'text', 'label' => 'subtitle', 'field' => 'subtitle'],
            'eraCms.admin.list.section.news.field.published_at' => ['type' => 'date', 'field' => 'published_at', 'orderable' => true, 'roles' => ['su']],
            'eraCms.admin.list.section.news.field.created_at.orderable' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $operation
     * @return array<string, array<string, mixed>>
     */
    private function parameters(array $operation): array
    {
        return array_column($operation['parameters'], null, 'name');
    }

    /**
     * The structural rules of OpenAPI 3.1 the document could break: every `$ref`
     * resolves, every operation has responses and a unique id, every path template
     * parameter is declared as a required path parameter, no parameter repeats,
     * and every operation tag is declared.
     *
     * @param  array<string, mixed>  $document
     * @return list<string>
     */
    private function openApiViolations(array $document): array
    {
        $violations = [];

        array_walk_recursive($document, function (mixed $value, int|string $key) use ($document, &$violations): void {
            if ($key === '$ref' && data_get($document, str_replace('/', '.', substr((string) $value, 2))) === null) {
                $violations[] = 'unresolved '.$value;
            }
        });

        $tags = array_column($document['tags'], 'name');
        $operationIds = [];
        foreach ($document['paths'] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                $where = $method.' '.$path;
                $operationIds[] = $operation['operationId'];
                if (($operation['responses'] ?? []) === []) {
                    $violations[] = $where.' has no responses';
                }
                $declared = array_map(fn (array $parameter): string => $parameter['in'].':'.$parameter['name'], $operation['parameters']);
                if (count($declared) !== count(array_unique($declared))) {
                    $violations[] = $where.' repeats a parameter';
                }
                preg_match_all('/\{([^}]+)\}/', (string) $path, $templated);
                foreach ($templated[1] as $name) {
                    $parameter = collect($operation['parameters'])->first(fn (array $p): bool => $p['in'] === 'path' && $p['name'] === $name);
                    if (($parameter['required'] ?? false) !== true) {
                        $violations[] = $where.' does not declare {'.$name.'}';
                    }
                }
                foreach (array_diff($operation['tags'], $tags) as $tag) {
                    $violations[] = $where.' uses undeclared tag '.$tag;
                }
            }
        }

        if (count($operationIds) !== count(array_unique($operationIds))) {
            $violations[] = 'duplicate operationId';
        }

        return $violations;
    }

    private function authenticate(string $role): AdminUser
    {
        $operator = AdminUser::factory()->create(['is_active' => 1]);
        $operator->roles()->attach(Role::query()->firstOrCreate(['name' => $role], ['display_name' => ucfirst($role), 'level' => 10]));
        $this->app['auth']->forgetGuards();
        $this->withToken($operator->createToken('Read')->plainTextToken);

        return $operator;
    }
}
