<?php

namespace App\eraCms\Admin;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Domain\Admin\DashboardGroup;
use Illuminate\Support\Collection;

class NavBarComponent extends NavigationBaseComponent
{
    /**
     * @return Collection<int, array{title: string, url: string, iconClass: string, target: mixed, section: string, sectionTitle: string, submenu: Collection<int, array<string, mixed>>, startClosed?: true}>
     */
    public function getData(): Collection
    {
        $groupSubmenus = [];

        foreach ($this->withoutHiddenGroupsAndSections($this->getMenuItems('menu.top-bar.show')) as $_code => $section) {
            $link = [
                'title' => $this->getLabel($_code, $section),
                'url' => $this->resolveUrl($section),
                'iconClass' => 'fas fa-'.$section['icon'],
                'target' => $this->getAttribute($section, 'target_url'),
                'section' => $_code,
            ];
            $submenu = $this->getNavBarSubItems($section);
            $group = data_get($section, 'menu.top-bar.group')
                ? AdminSectionConfig::fromArray($section, $_code)->dashboardSection()
                : null;

            if ($group !== null && isset($groupSubmenus[$group])) {
                $groupSubmenus[$group]->push($link, ...$submenu);

                continue;
            }

            $item = $link + ['sectionTitle' => '', 'submenu' => $submenu];

            if ($group !== null) {
                $dashboardGroup = DashboardGroup::find($group);
                $item['sectionTitle'] = $dashboardGroup?->label() ?? $group;
                $groupSubmenus[$group] = $submenu;

                if ($dashboardGroup?->startsClosed()) {
                    $item['startClosed'] = true;
                }
            }

            $this->data->push($item);
        }

        return $this->data;
    }

    /**
     * @param  array<string, mixed>  $section
     * @return Collection<int, array{title: string, url: string, iconClass: string, target: mixed, section: string}>
     */
    public function getNavBarSubItems(array $section): Collection
    {
        $data = collect();

        if (isset($section['menu']['top-bar']['submodel'])) {
            foreach ($this->withoutHiddenGroupsAndSections($this->getSubMenuItems($section['menu']['top-bar']['submodel'])) as $_code => $item) {
                $data->push([
                    'title' => $this->getLabel($_code, $item),
                    'url' => ma_get_admin_list_url($_code),
                    'iconClass' => 'fas fa-'.$item['icon'],
                    'target' => data_get($section, 'target_url'),
                    'section' => $_code,
                ]);
            }
        }

        return $data;
    }
}
