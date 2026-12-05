<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * The admin pages of the Admin API documentation serve, on the session, what the signed-in
 * operator's tokens get, and only to operators who may hold tokens.
 */
class AdminApiDocsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_page_links_the_operators_documents(): void
    {
        $this->actingAs($this->operatorWithRole('admin'), 'admin')
            ->get(route('admin_api_docs'))
            ->assertOk()
            ->assertSee(route('admin_api_docs_openapi'), escape: false)
            ->assertSee(route('admin_api_docs_postman'), escape: false);
    }

    #[Test]
    public function the_session_document_is_the_one_the_operators_token_gets(): void
    {
        config(['eraCms.admin.list.section.tags.roles' => ['su']]);
        $operator = $this->operatorWithRole('admin');

        $sessionDocument = $this->actingAs($operator, 'admin')->getJson(route('admin_api_docs_openapi'))->assertOk()->json();

        $this->app['auth']->forgetGuards();
        $tokenDocument = $this->withToken($operator->createToken('Read')->plainTextToken)
            ->getJson('/api/admin/v1/openapi.json')->assertOk()->json();

        $this->assertSame($tokenDocument, $sessionDocument);
        $this->assertArrayNotHasKey('/tags', $sessionDocument['paths']);
    }

    #[Test]
    public function the_documents_download_as_files(): void
    {
        $this->actingAs($this->operatorWithRole('admin'), 'admin');

        $this->get(route('admin_api_docs_postman'))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="eracms-admin.postman_collection.json"')
            ->assertJsonPath('info.schema', 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json');

        $this->get(route('admin_api_docs_openapi', ['download' => 1]))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="eracms-admin.openapi.json"');
    }

    #[Test]
    #[TestWith(['admin_api_docs'])]
    #[TestWith(['admin_api_docs_openapi'])]
    #[TestWith(['admin_api_docs_postman'])]
    public function an_operator_who_may_not_hold_tokens_is_refused(string $routeName): void
    {
        $this->actingAs($this->operatorWithRole('editor'), 'admin')->get(route($routeName))->assertForbidden();
    }

    #[Test]
    public function the_pages_are_refused_while_the_admin_api_is_off(): void
    {
        config(['eraCms.api.routes.admin.enabled' => false]);

        $this->actingAs($this->operatorWithRole('su'), 'admin')->get(route('admin_api_docs'))->assertForbidden();
    }

    private function operatorWithRole(string $role): AdminUser
    {
        $operator = AdminUser::factory()->create(['is_active' => 1, 'locale' => 'en']);
        $operator->roles()->attach(Role::query()->firstOrCreate(['name' => $role], ['display_name' => ucfirst($role), 'level' => 10]));

        return $operator;
    }
}
