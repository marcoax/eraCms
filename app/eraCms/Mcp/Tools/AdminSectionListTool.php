<?php

namespace App\eraCms\Mcp\Tools;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Domain\Admin\DashboardGroup;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('admin_section_list')]
#[IsReadOnly]
#[Description('List the Admin Sections configured in config/eraCms/admin/list.php by Dashboard Group. Each group reports whether it is `hidden`: the dashboard and the sidebar then skip all its sections. Each Admin Section reports its key, title, its configured `menu.home` flag and whether it is `hidden` itself: its dashboard card shows only when `menu.home` is set and neither the section nor its group is hidden; a hidden section also leaves the sidebar. Both reflect the configuration only: the dashboard also hides cards the logged-in operator may not see.')]
class AdminSectionListTool extends Tool
{
    public function handle(Request $request): ResponseFactory
    {
        $groups = [];

        foreach (config('eraCms.admin.list.section', []) as $key => $values) {
            $section = AdminSectionConfig::fromArray($values, $key);

            $groups[$section->dashboardSection()][] = [
                'key' => $key,
                'title' => $section->title(),
                'dashboard_card' => (bool) data_get($values, 'menu.home', false),
                'hidden' => $section->isHidden(),
            ];
        }

        return Response::structured(['groups' => collect($groups)
            ->map(fn (array $sections, string $dashboardGroup): array => [
                'section' => $dashboardGroup,
                'hidden' => DashboardGroup::find($dashboardGroup)?->isHidden() ?? false,
                'modules' => $sections,
            ])
            ->values()
            ->all()]);
    }

    /**
     * @return array<string, never>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
