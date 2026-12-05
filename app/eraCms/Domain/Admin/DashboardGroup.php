<?php

namespace App\eraCms\Domain\Admin;

use Illuminate\Support\Facades\Lang;

/**
 * A Dashboard Group declared under `groups` in `config/eraCms/admin/list.php`:
 * the one place dashboard, sidebar and admin_config_check read a group from.
 */
final readonly class DashboardGroup
{
    /**
     * @param  array{label?: string, hidden?: bool, startClosed?: bool}  $values
     */
    private function __construct(
        public string $code,
        private array $values,
    ) {}

    /**
     * The group declared under `code`, or null when `groups` does not declare it.
     */
    public static function find(string $code): ?self
    {
        $values = config("eraCms.admin.list.groups.{$code}");

        return is_array($values) ? new self($code, $values) : null;
    }

    /**
     * The group declared under `code` in a `groups` list read from somewhere other than the
     * loaded configuration, such as the installer reading list.php from disk.
     *
     * @param  array{label?: string, hidden?: bool, startClosed?: bool}  $values
     */
    public static function fromDeclaration(string $code, array $values): self
    {
        return new self($code, $values);
    }

    /**
     * The label of the group `code`: its translated label, or the code as written when the
     * group is not declared or its label has no translation.
     */
    public static function labelFor(string $code): string
    {
        return self::find($code)?->label() ?? $code;
    }

    public function label(): string
    {
        $label = $this->values['label'] ?? null;

        return is_string($label) && Lang::has($label) ? __($label) : $this->code;
    }

    /**
     * Whether the dashboard and the sidebar skip every section of the group. It never
     * disables or authorizes a section: each stays reachable to the operators it grants.
     */
    public function isHidden(): bool
    {
        return (bool) ($this->values['hidden'] ?? false);
    }

    public function startsClosed(): bool
    {
        return (bool) ($this->values['startClosed'] ?? false);
    }
}
