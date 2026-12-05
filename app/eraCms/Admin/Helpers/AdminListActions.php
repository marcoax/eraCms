<?php

namespace App\eraCms\Admin\Helpers;

use App\eraCms\Admin\Dictionary\ListRowAction;
use App\eraCms\Domain\Admin\AdminSectionConfig;

/**
 * Keep section configuration and operator role checks together so every renderer
 * uses the same row action permissions.
 */
class AdminListActions
{
    /** @var ?list<ListRowAction> */
    private ?array $permitted = null;

    public function __construct(private AdminSectionConfig $section) {}

    /**
     * @return list<ListRowAction>
     */
    public function permitted(): array
    {
        return $this->permitted ??= array_values(array_filter(
            ListRowAction::cases(),
            fn (ListRowAction $action): bool => (bool) auth_user('admin')->action($action->value, $this->section),
        ));
    }

    public function allows(string $action): bool
    {
        $case = ListRowAction::tryFrom($action);

        return $case instanceof ListRowAction && in_array($case, $this->permitted(), true);
    }
}
