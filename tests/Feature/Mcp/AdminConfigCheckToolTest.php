<?php

namespace Tests\Feature\Mcp;

use App\eraCms\Mcp\EraCmsServer;
use App\eraCms\Mcp\Tools\AdminConfigCheckTool;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Config;
use Laravel\Mcp\Server\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminConfigCheckToolTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function the_shipped_configuration_has_no_findings(): void
    {
        $response = EraCmsServer::tool(AdminConfigCheckTool::class);

        $response->assertExactStructuredContent(['findings' => []]);
    }

    #[Test]
    public function it_resolves_unqualified_article_sorts_against_the_joined_list_query(): void
    {
        Config::set('eraCms.admin.list.section.articles.field.id.order_field', 'id');
        Config::set('eraCms.admin.list.section.articles.field.title.order_field', 'title');

        EraCmsServer::tool(AdminConfigCheckTool::class)->assertExactStructuredContent(['findings' => [
            ['key' => 'articles', 'check' => 'unorderable_column', 'message' => 'Column `title` is declared orderable, but the list query cannot sort by `title`.'],
        ]]);

        Config::set('eraCms.admin.list.section.articles.whereFilter', "article_translations.locale = 'it'");

        EraCmsServer::tool(AdminConfigCheckTool::class)->assertExactStructuredContent(['findings' => []]);
    }

    #[Test]
    public function it_reports_a_visibility_predicate_admin_users_do_not_define(): void
    {
        $response = $this->checkSections([
            'api_docs' => ['route' => 'admin_api_docs', 'visible_if' => 'canHoldApiTokens'],
            'reports' => ['model' => 'Report', 'visible_if' => 'canSeeReports'],
            'exports' => ['model' => 'Export', 'visible_if' => ['canExport']],
        ]);

        $response->assertExactStructuredContent(['findings' => [
            ['key' => 'reports', 'check' => 'unknown_visibility_predicate', 'message' => 'AdminUser defines no `visible_if` method `canSeeReports`: the entry is hidden from every operator.'],
            ['key' => 'exports', 'check' => 'unknown_visibility_predicate', 'message' => 'AdminUser defines no `visible_if` method `array`: the entry is hidden from every operator.'],
        ]]);
    }

    #[Test]
    public function it_reports_a_route_that_does_not_exist_on_a_menu_entry_only(): void
    {
        $response = $this->checkSections([
            'api_docs' => ['route' => 'admin_api_docs', 'icon' => 'book', 'menu' => ['tool' => ['show' => true]]],
            'reports' => ['route' => 'admin_reports', 'icon' => 'chart', 'menu' => ['home' => true]],
            'exports' => ['route' => 42, 'icon' => 'file', 'menu' => ['home' => true]],
            'pages' => ['route' => false, 'model' => 'Article', 'icon' => 'file', 'menu' => ['home' => true]],
            'spaces' => ['route' => ' ', 'model' => 'Article', 'icon' => 'file', 'menu' => ['home' => true]],
            'unlisted' => ['route' => 'admin_unlisted'],
        ]);

        $response->assertExactStructuredContent(['findings' => [
            ['key' => 'reports', 'check' => 'unknown_route', 'message' => 'No route is named `admin_reports`.'],
            ['key' => 'exports', 'check' => 'unknown_route', 'message' => 'No route is named `int`.'],
            ['key' => 'spaces', 'check' => 'unknown_route', 'message' => 'No route is named ` `.'],
        ]]);
    }

    #[Test]
    public function it_reports_a_menu_entry_without_destination_but_not_an_entry_in_no_menu(): void
    {
        $response = $this->checkSections([
            'dashboard_only' => ['extra_url' => false, 'icon' => 'home', 'menu' => ['home' => true]],
            'hidden' => ['menu' => ['home' => false]],
            'website' => ['extra_url' => 'https://eracms.com', 'icon' => 'globe', 'menu' => ['home' => true]],
            'pages' => ['model' => 'Article', 'icon' => 'file', 'menu' => ['home' => true]],
        ]);

        $response->assertExactStructuredContent(['findings' => [
            ['key' => 'dashboard_only', 'check' => 'missing_destination', 'message' => 'The entry is shown in a menu but has no `model`, `route` or `extra_url` to link to.'],
        ]]);
    }

    #[Test]
    public function it_reports_a_missing_icon_on_menu_and_submenu_entries_only(): void
    {
        $response = $this->checkSections([
            'pages' => ['model' => 'Article', 'menu' => ['top-bar' => ['show' => true, 'submodel' => [
                'tags' => ['model' => 'Tag'],
                'categories' => ['model' => 'Category', 'icon' => 'tag'],
            ]]]],
            'imports' => ['model' => 'Import', 'menu' => ['tool' => ['show' => true]]],
            'news' => ['model' => 'News', 'menu' => ['home' => true]],
            'faqs' => ['model' => 'Faq', 'menu' => ['home' => false]],
        ]);

        $response->assertExactStructuredContent(['findings' => [
            ['key' => 'pages', 'check' => 'missing_icon', 'message' => 'The entry is shown in a menu but has no `icon`.'],
            ['key' => 'pages.tags', 'check' => 'missing_icon', 'message' => 'The entry is shown in a menu but has no `icon`.'],
            ['key' => 'imports', 'check' => 'missing_icon', 'message' => 'The entry is shown in a menu but has no `icon`.'],
            ['key' => 'news', 'check' => 'missing_icon', 'message' => 'The entry is shown in a menu but has no `icon`.'],
        ]]);
    }

    #[Test]
    public function it_checks_a_submenu_entry_through_the_section_it_names(): void
    {
        $response = $this->checkSections([
            'pages' => ['model' => 'Article', 'icon' => 'file', 'menu' => ['top-bar' => ['show' => true, 'submodel' => [
                'tags' => [],
                'categories' => [],
            ]]]],
            'tags' => ['model' => 'Tag', 'icon' => 'tag'],
            'categories' => ['model' => 'Category'],
        ]);

        $response->assertExactStructuredContent(['findings' => [
            ['key' => 'pages.categories', 'check' => 'missing_icon', 'message' => 'The entry is shown in a menu but has no `icon`.'],
        ]]);
    }

    #[Test]
    public function it_reports_a_dashboard_group_that_is_not_declared(): void
    {
        $response = $this->checkSections([
            'pages' => ['model' => 'Article', 'section' => 'cms'],
            'events' => ['model' => 'Event', 'section' => 'agenda'],
        ]);

        $response->assertExactStructuredContent(['findings' => [
            ['key' => 'events', 'check' => 'unknown_group', 'message' => 'No Dashboard Group `agenda` is declared under `groups`: dashboard and sidebar show the raw key.'],
        ]]);
    }

    #[Test]
    public function it_continues_checking_sections_after_a_null_submenu(): void
    {
        $response = $this->checkSections([
            'pages' => ['model' => 'Article', 'icon' => 'file', 'menu' => ['top-bar' => ['show' => true, 'submodel' => null]]],
            'news' => ['model' => 'News', 'menu' => ['home' => true]],
        ]);

        $response->assertExactStructuredContent(['findings' => [
            ['key' => 'news', 'check' => 'missing_icon', 'message' => 'The entry is shown in a menu but has no `icon`.'],
        ]]);
    }

    #[Test]
    public function it_does_not_check_submenu_items_of_an_entry_outside_the_top_bar(): void
    {
        $response = $this->checkSections([
            'pages' => ['model' => 'Article', 'menu' => ['top-bar' => ['show' => false, 'submodel' => [
                'tags' => ['model' => 'Tag', 'roles' => 5, 'visible_if' => 'canSeeTags'],
            ]]]],
        ]);

        $response->assertExactStructuredContent(['findings' => []]);
    }

    #[Test]
    public function it_reports_roles_that_are_neither_a_list_nor_a_string_including_on_submenu_entries(): void
    {
        $response = $this->checkSections([
            'pages' => ['model' => 'Article', 'icon' => 'file', 'roles' => 5, 'menu' => ['top-bar' => ['show' => true, 'submodel' => [
                'tags' => ['model' => 'Tag', 'icon' => 'tag', 'roles' => true, 'visible_if' => 'canSeeTags'],
                'categories' => ['model' => 'Category', 'icon' => 'tag', 'roles' => ['su', 'admin']],
            ]]]],
            'news' => ['model' => 'News', 'roles' => 'admin'],
            'faqs' => ['model' => 'Faq', 'roles' => ['admin', ['nested']]],
        ]);

        $response->assertExactStructuredContent(['findings' => [
            ['key' => 'pages', 'check' => 'invalid_roles', 'message' => '`roles` must be a list of role names or a single role name.'],
            ['key' => 'pages.tags', 'check' => 'invalid_roles', 'message' => '`roles` must be a list of role names or a single role name.'],
            ['key' => 'pages.tags', 'check' => 'unknown_visibility_predicate', 'message' => 'AdminUser defines no `visible_if` method `canSeeTags`: the entry is hidden from every operator.'],
            ['key' => 'faqs', 'check' => 'invalid_roles', 'message' => '`roles` must be a list of role names or a single role name.'],
        ]]);
    }

    /**
     * @param  array<string, array<string, mixed>>  $sections
     */
    private function checkSections(array $sections): TestResponse
    {
        Config::set('eraCms.admin.list.section', $sections);

        return EraCmsServer::tool(AdminConfigCheckTool::class);
    }
}
