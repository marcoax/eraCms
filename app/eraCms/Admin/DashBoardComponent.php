<?php

namespace App\eraCms\Admin;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Domain\Admin\DashboardGroup;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class DashBoardComponent extends NavigationBaseComponent
{
    public function init(): void
    {
        $this->data->push([
            'title' => 'Website',
            'url' => url()->to(''),
            'iconClass' => 'fas fa-globe',
            'target' => '_new',
            'footer_url' => url()->to(''),
            'footer_icon' => 'fas fa-external-link-alt',
            'section' => 'See website',
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getData(): Collection
    {
        $this->init();
        foreach ($this->withoutHiddenGroupsAndSections($this->getMenuItems('menu.home')) as $_code => $section) {
            $model = $this->resolveModelObject($section);
            $group = AdminSectionConfig::fromArray($section, $_code)->dashboardSection();
            $this->data->push([
                'title' => $this->getLabel($_code, $section),
                'model' => $this->getAttribute($section, 'model'),
                'url' => $this->resolveUrl($section),
                'iconClass' => 'fas fa-'.$section['icon'],
                'pills' => $this->getPillsContent($model),
                'footer_url' => (data_get($section, 'actions.create')) ? ma_get_admin_create_url($section['model']) : '',
                'target' => $this->getAttribute($section, 'target_url'),
                'total' => $model !== null ? $this->getTotalAmount($section, $model) : null,
                'section' => $group,
                'sectionTitle' => DashboardGroup::labelFor($group),
            ]);
        }

        return $this->data;
    }

    /**
     * @param  array<string, mixed>  $section
     */
    public function getTotalAmount(array $section, Model $model): ?string
    {
        return (data_get($section, 'total')) ? StoreHelper::formatPrice($model::sum(data_get($section, 'total'))) : null;
    }

    /**
     * @param  array<string, mixed>  $section
     */
    public function resolveModelObject(array $section): ?Model
    {
        if ($this->getAttribute($section, 'model')) {
            $modelClass = getModelFromString($section['model']);

            return new $modelClass;
        }

        return null;
    }

    public function getPillsContent(?Model $model): ?int
    {
        return ($model !== null)
            ? $model::count()
            : null;
    }
}
