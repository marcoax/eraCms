<?php

namespace Tests\Feature\Mcp;

use App\eraCms\Mcp\EraCmsServer;
use App\eraCms\Mcp\Tools\AdminModulePlanTool;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminModulePlanToolTest extends TestCase
{
    private const array SPEC = [
        'version' => 1,
        'entity' => 'WorkshopPreview',
        'labels' => ['it' => 'Laboratori', 'en' => 'Workshops'],
        'roles' => ['admin'],
        'fields' => [['name' => 'title', 'type' => 'string']],
    ];

    #[Test]
    public function it_previews_the_module_without_generating_it(): void
    {
        EraCmsServer::tool(AdminModulePlanTool::class, self::SPEC)
            ->assertStructuredContentPath('table', 'workshop_previews')
            ->assertStructuredContentPath('columns.1.name', 'title')
            ->assertStructuredContentPath('roles', ['admin']);

        self::assertFileDoesNotExist(app_path('Models/WorkshopPreview.php'));
    }

    #[Test]
    public function it_returns_all_spec_problems(): void
    {
        $arguments = [...self::SPEC, 'fields' => [
            ['name' => 'id', 'type' => 'integer'],
            ['name' => 'is_active', 'type' => 'boolean'],
        ]];
        $problems = [
            'fields.0: id is always generated; remove it from the spec.',
            'fields.1: is_active is always generated; remove it from the spec.',
        ];

        EraCmsServer::tool(AdminModulePlanTool::class, $arguments)
            ->assertHasErrors($problems)
            ->assertExactStructuredContent(['problems' => $problems]);
    }

    #[Test]
    public function it_reports_an_existing_admin_section(): void
    {
        EraCmsServer::tool(AdminModulePlanTool::class, [...self::SPEC, 'entity' => 'Article'])
            ->assertHasErrors(['The Admin Section [articles] already exists in config/eraCms/admin/list.php.']);
    }
}
