<?php

namespace Tests\Feature\Mcp;

use App\eraCms\Mcp\EraCmsServer;
use App\eraCms\Mcp\Tools\AdminSectionListTool;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminSectionListToolTest extends TestCase
{
    #[Test]
    public function it_lists_every_admin_section_by_dashboard_group_with_its_configured_card_and_whether_it_and_its_group_are_hidden(): void
    {
        Config::set('eraCms.admin.list.section', [
            'articles' => ['title' => 'Pages', 'section' => 'cms', 'menu' => ['home' => true]],
            'orders' => ['title' => 'Orders', 'section' => 'shop', 'menu' => ['home' => true]],
            'tags' => ['title' => 'Tags', 'hidden' => true, 'menu' => ['home' => true]],
            'roles' => ['title' => 'Roles', 'section' => 'users'],
            'links' => ['title' => 'eracms.com', 'section' => ' ', 'menu' => ['home' => false]],
        ]);
        Config::set('eraCms.admin.list.groups', [
            'cms' => ['label' => 'admin.label.cms_group'],
            'shop' => ['label' => 'admin.label.shop_group', 'hidden' => true],
            'users' => ['label' => 'admin.label.users_group'],
        ]);

        $response = EraCmsServer::tool(AdminSectionListTool::class);

        $response->assertExactStructuredContent(['groups' => [
            ['section' => 'cms', 'hidden' => false, 'modules' => [
                ['key' => 'articles', 'title' => 'Pages', 'dashboard_card' => true, 'hidden' => false],
                ['key' => 'tags', 'title' => 'Tags', 'dashboard_card' => true, 'hidden' => true],
                ['key' => 'links', 'title' => 'eracms.com', 'dashboard_card' => false, 'hidden' => false],
            ]],
            ['section' => 'shop', 'hidden' => true, 'modules' => [
                ['key' => 'orders', 'title' => 'Orders', 'dashboard_card' => true, 'hidden' => false],
            ]],
            ['section' => 'users', 'hidden' => false, 'modules' => [
                ['key' => 'roles', 'title' => 'Roles', 'dashboard_card' => false, 'hidden' => false],
            ]],
        ]]);
    }
}
