<?php

namespace App\eraCms\Admin;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Domain\Admin\DashboardGroup;
use App\eraCms\Domain\Admin\Service\AdminSectionResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class NavigationBaseComponent
{
    protected Collection $data;

    protected Request $request;

    /** @var array<string, mixed> */
    protected array $config;

    public function __construct(Request $request)
    {
        $this->request = $request;
        $this->config = config('eraCms.admin.list');
        $this->data = collect();
    }

    /**
     * @return Collection<string, array<string, mixed>>
     */
    public function getMenuItems(string $filter): Collection
    {
        return collect($this->config['section'])->where($filter)->filter(
            fn (array $section): bool => $this->isVisible($section)
        );
    }

    /**
     * @param  array<string, array<string, mixed>>  $submenuItems  keyed by section code
     * @return Collection<string, array<string, mixed>>
     *
     * @see AdminSectionResolver::submenuEntry()
     */
    public function getSubMenuItems(array $submenuItems): Collection
    {
        return collect($submenuItems)
            ->map(fn (array $item, string $_code): array => AdminSectionResolver::submenuEntry($_code, $item))
            ->filter(fn (array $section): bool => $this->isVisible($section));
    }

    /**
     * @param  Collection<string, array<string, mixed>>  $sections  keyed by section code
     * @return Collection<string, array<string, mixed>>
     *
     * @see DashboardGroup::isHidden()
     * @see AdminSectionConfig::isHidden()
     */
    protected function withoutHiddenGroupsAndSections(Collection $sections): Collection
    {
        return $sections->reject(function (array $section, string $_code): bool {
            $config = AdminSectionConfig::fromArray($section, $_code);

            return $config->isHidden() || (DashboardGroup::find($config->dashboardSection())?->isHidden() ?? false);
        });
    }

    /**
     * @param  array<string, mixed>  $section  menu entry: its roles, then its optional `visible_if` AdminUser predicate (e.g. `canHoldApiTokens`), which fails when the operator does not define it
     * @return bool whether the operator passes the entry's own checks; its own and its Dashboard Group's `hidden` flags are applied separately
     *
     * @see withoutHiddenGroupsAndSections()
     */
    protected function isVisible(array $section): bool
    {
        $operator = auth_user('admin');
        $predicate = data_get($section, 'visible_if');

        return $operator->canViewSection($section)
            && ($predicate === null || (method_exists($operator, $predicate) && $operator->{$predicate}()));
    }

    /**
     * @param  array<string, mixed>  $section
     */
    public function getLabel(string $_code, array $section): string
    {
        return AdminSectionResolver::label($_code, (string) ($section['title'] ?? ''));
    }

    /**
     * @param  array<string, mixed>  $section
     */
    public function getAttribute(array $section, string $attribute, mixed $fall_back = null): mixed
    {
        return (data_get($section, $attribute, $fall_back))
            ?: null;
    }

    /**
     * @param  array<string, mixed>  $section
     */
    public function resolveUrl(array $section): string
    {
        return AdminSectionResolver::resolveUrl($section);
    }
}
