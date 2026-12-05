<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\AdminList;
use App\eraCms\Admin\Dictionary\ListMobileRole;
use App\eraCms\Admin\Dictionary\ListRowAction;
use App\eraCms\Admin\Helpers\AdminListActions;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminListRenderingTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function suggest_filter_names_the_endpoint_section_and_field_it_searches(): void
    {
        $fieldConfig = collect(['type' => 'suggest', 'label' => 'author']);

        $view = $this->blade(
            '<x-ui.suggestable name="admin_user_id" section="adminusers" :field-config="$fieldConfig" class="form-control" />',
            compact('fieldConfig'),
        );

        $view->assertSee('class="suggest-remote', false)
            ->assertSee('name="admin_user_id"', false)
            ->assertSee('data-url="'.route('admin.api.suggest').'"', false)
            ->assertSee('data-section="adminusers"', false)
            ->assertSee('data-field="admin_user_id"', false);
    }

    #[Test]
    public function rows_open_a_row_group_only_when_the_discriminator_changes(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $articles = collect(['Editorial', 'Editorial', 'News', 'Editorial'])
            ->map(fn (string $domain): Article => Article::factory()->make(['domain' => $domain]));

        $rows = (new AdminList($this->sectionConfig(['group_by_separator_field' => 'domain'])))->rows($articles);

        $this->assertSame(['Editorial', 'Editorial', 'News', 'Editorial'], array_column($rows, 'rowGroup'));
        $this->assertSame([true, false, true, true], array_column($rows, 'opensRowGroup'));
    }

    #[Test]
    public function a_request_that_imposes_an_ordering_opens_no_row_group(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $articles = collect(['Editorial', 'News'])
            ->map(fn (string $domain): Article => Article::factory()->make(['domain' => $domain]));

        request()->merge(['orderBy' => 'title']);

        $rows = (new AdminList($this->sectionConfig(['group_by_separator_field' => 'domain'])))->rows($articles);

        $this->assertSame(['Editorial', 'News'], array_column($rows, 'rowGroup'));
        $this->assertSame([false, false], array_column($rows, 'opensRowGroup'));
    }

    #[Test]
    public function an_empty_ordering_keeps_the_default_order_and_its_row_groups(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $articles = collect(['Editorial', 'News'])
            ->map(fn (string $domain): Article => Article::factory()->make(['domain' => $domain]));

        request()->merge(['orderBy' => '', 'orderType' => '']);

        $rows = (new AdminList($this->sectionConfig(['group_by_separator_field' => 'domain'])))->rows($articles);

        $this->assertSame([true, true], array_column($rows, 'opensRowGroup'));
    }

    #[Test]
    public function rows_carry_no_row_group_when_the_section_declares_none(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $articles = collect([Article::factory()->make(['domain' => 'Editorial'])]);

        $rows = (new AdminList($this->sectionConfig()))->rows($articles);

        $this->assertNull($rows[0]->rowGroup);
        $this->assertFalse($rows[0]->opensRowGroup);
    }

    #[Test]
    public function custom_extra_header_renders_even_when_the_list_is_empty(): void
    {
        $this->actingAs($this->admin(), 'admin');
        View::addNamespace('cleanup', base_path('tests/Fixtures/Admin'));
        config(['eraCms.admin.list.section.articles.list_custom_header' => 'cleanup::cleanup-header']);

        $response = $this->getJson(route('admin_list_data', ['section' => 'articles']))->assertOk()
            ->assertJsonPath('data.rows', [])
            ->assertJsonPath('data.extensions.header.kind', 'blade');
        $this->assertStringContainsString('Configured cleanup header', $response->json('data.extensions.header.html'));
    }

    #[Test]
    public function sidebar_actions_use_the_related_section(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $article = Article::factory()->create();
        $child = Article::factory()->create(['parent_id' => $article->id, 'title' => 'Related article']);
        config([
            'eraCms.admin.list.section.articles.actions' => ['edit' => 1, 'delete' => 0],
            'eraCms.admin.list.section.articles.field_searchable.is_active.roles' => ['su'],
        ]);
        request()->query->replace(['title' => 'Related', 'is_active' => '1']);
        $relationConfig = ['model' => 'articles', 'foreign_relation' => 'parent', 'fields' => ['title']];

        $sidebar = $this->view('admin.common.edit-sidebar-relation-item', ['article' => $article, 'relation' => 'children', 'relationConfig' => $relationConfig]);

        $edit = route('admin_edit', ['section' => 'articles', 'id' => $child->id, 'title' => 'Related']);
        $sidebar->assertSee('Related article')->assertSee('href="'.e($edit).'"', false)
            ->assertSee('data-role="edit-item"', false)->assertDontSee('data-role="delete-item"', false);
    }

    #[Test]
    public function a_row_action_restricted_by_role_is_not_permitted(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $sectionConfig = $this->sectionConfig(['actions' => ['edit' => 1, 'delete' => ['roles' => ['su']]]]);

        $permitted = (new AdminListActions($sectionConfig))->permitted();

        $this->assertSame([ListRowAction::Edit], $permitted);
        $this->assertTrue((new AdminListActions($sectionConfig))->allows('edit'));
        $this->assertFalse((new AdminListActions($sectionConfig))->allows('delete'));
    }

    #[Test]
    public function delete_is_the_last_row_action(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $sectionConfig = $this->sectionConfig(['actions' => ['delete' => 1, 'edit' => 1, 'edit-modal' => 1]]);

        $permitted = (new AdminListActions($sectionConfig))->permitted();

        $this->assertSame([ListRowAction::Edit, ListRowAction::EditModal, ListRowAction::Delete], $permitted);
    }

    #[Test]
    #[TestWith([['type' => 'editable', 'field' => 'title', 'mobile' => 'title'], ListMobileRole::CONTROL])]
    #[TestWith([['type' => 'boolean', 'field' => 'is_active', 'mobile' => 'meta'], ListMobileRole::CONTROL])]
    #[TestWith([['type' => 'editable', 'field' => 'sort', 'mobile' => false], ListMobileRole::HIDDEN])]
    #[TestWith([['type' => 'image', 'field' => 'image'], ListMobileRole::MEDIA])]
    public function an_input_or_a_switch_is_never_repeated_in_the_mobile_summary(array $field, ListMobileRole $role): void
    {
        $this->assertSame($role, ListMobileRole::forColumn($field, $field['field']));
    }

    /**
     * @return array<string, mixed>
     */
    private function listConfig(): array
    {
        return [
            'model' => 'Article',
            'field' => ['title' => ['type' => 'text', 'field' => 'title', 'class' => 'text-start', 'orderable' => true]],
            'actions' => ['edit' => 1, 'delete' => 1, 'selectable' => 1],
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function sectionConfig(array $values = []): AdminSectionConfig
    {
        return AdminSectionConfig::fromArray($values + $this->listConfig(), 'articles');
    }

    private function admin(): AdminUser
    {
        $admin = AdminUser::factory()->create(['locale' => 'en']);
        $admin->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 2]));

        return $admin;
    }
}
