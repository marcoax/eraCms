<?php

namespace Tests\Feature\Mcp;

use App\eraCms\Mcp\EraCmsServer;
use App\eraCms\Mcp\Tools\AdminSectionDescribeTool;
use App\eraCms\Mcp\Tools\AdminSectionListTool;
use Illuminate\Support\Facades\Config;
use Illuminate\Testing\Fluent\AssertableJson;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminSectionDescribeToolTest extends TestCase
{
    #[Test]
    public function it_describes_the_exact_section_and_prefers_the_configured_route(): void
    {
        Config::set('eraCms.admin.list.section', [
            'orders' => ['model' => 'Order', 'title' => 'All orders'],
            'orders.archive' => [
                'model' => 'Order',
                'title' => 'Order archive',
                'section' => 'shop',
                'route' => 'configured.route.not.registered',
                'extra_url' => 'old_orders',
                'menu' => ['home' => true],
                'roles' => [2 => 'admin', 5 => 'auditor'],
                'visible_if' => 'canHoldApiTokens',
                'unrelated' => 'must not be returned',
            ],
        ]);

        $response = EraCmsServer::tool(AdminSectionDescribeTool::class, ['key' => 'orders.archive']);

        $response->assertExactStructuredContent([
            'key' => 'orders.archive',
            'title' => 'Order archive',
            'section' => 'shop',
            'config_file' => 'config/eraCms/admin/list.php',
            'model' => 'Order',
            'destination' => ['type' => 'named_route', 'route' => 'configured.route.not.registered'],
            'dashboard_card' => true,
            'roles' => ['admin', 'auditor'],
            'visible_if' => 'canHoldApiTokens',
        ]);
    }

    #[Test]
    public function it_describes_a_link_only_entry_without_exposing_url_details(): void
    {
        Config::set('eraCms.admin.list.section', [
            'docs' => [
                'title' => 'Docs',
                'section' => ' ',
                'extra_url' => 'https://user:pass@example.com:8443/private?token=secret#fragment',
                'menu' => ['home' => false],
            ],
        ]);

        $response = EraCmsServer::tool(AdminSectionDescribeTool::class, ['key' => 'docs']);

        $response->assertExactStructuredContent([
            'key' => 'docs',
            'title' => 'Docs',
            'section' => 'cms',
            'config_file' => 'config/eraCms/admin/list.php',
            'model' => null,
            'destination' => ['type' => 'external', 'scheme' => 'https', 'host' => 'example.com'],
            'dashboard_card' => false,
            'roles' => null,
            'visible_if' => null,
        ]);
    }

    #[Test]
    #[TestWith([['model' => 'Order', 'extra_url' => 'Person'], ['type' => 'admin_resource', 'resource' => 'people']])]
    #[TestWith([['extra_url' => 'Archive.Person'], ['type' => 'admin_resource', 'resource' => 'archive.people']])]
    #[TestWith([['model' => 'Person'], ['type' => 'model_list', 'resource' => 'people']])]
    #[TestWith([['route' => 42, 'extra_url' => false, 'model' => 'Person'], ['type' => 'model_list', 'resource' => 'people']])]
    #[TestWith([[], null])]
    #[TestWith([['extra_url' => 'https://'], ['type' => 'unrecognized_resource_override']])]
    #[TestWith([['model' => 'Order', 'extra_url' => 'orders?token=secret'], ['type' => 'unrecognized_resource_override']])]
    #[TestWith([['extra_url' => 'custom/resources'], ['type' => 'unrecognized_resource_override']])]
    public function it_reports_the_configured_destination_or_its_fallback(array $entry, ?array $destination): void
    {
        Config::set('eraCms.admin.option.path', '/installation-specific');
        Config::set('eraCms.admin.list.section', ['archive' => ['roles' => 'admin', ...$entry]]);

        $response = EraCmsServer::tool(AdminSectionDescribeTool::class, ['key' => 'archive']);

        $response->assertExactStructuredContent([
            'key' => 'archive',
            'title' => '',
            'section' => 'cms',
            'config_file' => 'config/eraCms/admin/list.php',
            'model' => $entry['model'] ?? null,
            'destination' => $destination,
            'dashboard_card' => false,
            'roles' => 'admin',
            'visible_if' => null,
        ]);
    }

    #[Test]
    public function it_describes_the_keys_returned_by_the_list_including_link_only_entries(): void
    {
        Config::set('eraCms.admin.list.section', [
            'orders.archive' => ['model' => 'Order'],
            'docs' => ['route' => 'documentation'],
        ]);

        $listedKeys = [];
        EraCmsServer::tool(AdminSectionListTool::class)->assertStructuredContent(function (AssertableJson $list) use (&$listedKeys): void {
            $listedKeys = array_column($list->toArray()['groups'][0]['modules'], 'key');
            $list->etc();
        });

        self::assertSame(['orders.archive', 'docs'], $listedKeys);
        foreach ($listedKeys as $key) {
            EraCmsServer::tool(AdminSectionDescribeTool::class, ['key' => $key])
                ->assertStructuredContentPath('key', $key);
        }
    }

    #[Test]
    #[TestWith([[]])]
    #[TestWith([['key' => " \t"]])]
    #[TestWith([['key' => 123]])]
    public function it_rejects_missing_blank_or_non_string_keys(array $arguments): void
    {
        $response = EraCmsServer::tool(AdminSectionDescribeTool::class, $arguments);

        $response->assertHasErrors(['The `key` argument must be a non-blank string.']);
    }

    #[Test]
    #[TestWith(['Order'])]
    #[TestWith([' orders '])]
    public function it_rejects_keys_that_do_not_exactly_match_a_list_entry(string $key): void
    {
        Config::set('eraCms.admin.list.section', ['orders' => ['model' => 'Order', 'title' => 'Order']]);

        $response = EraCmsServer::tool(AdminSectionDescribeTool::class, ['key' => $key]);

        $response->assertHasErrors(["Unknown admin entry key [{$key}]."]);
    }

    #[Test]
    #[TestWith([42])]
    #[TestWith([[['unrelated' => 'must not be returned']]])]
    public function it_reports_malformed_roles_as_an_error_naming_the_entry(mixed $roles): void
    {
        Config::set('eraCms.admin.list.section', ['orders' => ['roles' => $roles]]);

        $response = EraCmsServer::tool(AdminSectionDescribeTool::class, ['key' => 'orders']);

        $response->assertHasErrors(['Invalid roles configuration for admin entry [orders].']);
    }
}
