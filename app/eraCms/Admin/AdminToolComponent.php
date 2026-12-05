<?php

namespace App\eraCms\Admin;

use Illuminate\Support\Collection;

class AdminToolComponent extends NavigationBaseComponent
{
    /**
     * @return Collection<int, array{title: string, url: string, icon: string}>
     */
    public function getData(): Collection
    {
        $sections = $this->getMenuItems('menu.tool.show')
            ->sortBy('menu.tool.order');

        foreach ($sections as $_code => $section) {
            $this->data->push(
                [
                    'title' => $this->getLabel($_code, $section),
                    'url' => $this->resolveUrl($section),
                    'icon' => $section['icon'],
                ]
            );
        }

        return $this->data;
    }
}
