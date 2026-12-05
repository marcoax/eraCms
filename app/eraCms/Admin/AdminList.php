<?php

namespace App\eraCms\Admin;

use App\eraCms\Admin\Helpers\AdminListActions;
use App\eraCms\Admin\Helpers\AdminListRow;
use App\eraCms\Domain\Admin\AdminListOrder;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Lang;

class AdminList
{
    /** @var list<int> */
    private const array PAGE_SIZE_OPTIONS = [5, 25, 50, 100, 250, 500];

    /** @var Collection<int|string, array<string, mixed>|string> */
    private Collection $authorized_fields;

    private AdminListActions $actions;

    private string $row_group_field;

    /**
     * @var array<string, string>
     */
    private array $orderable_aliases;

    private ?AdminListOrder $order = null;

    public function __construct(private AdminSectionConfig $section)
    {
        $this->actions = new AdminListActions($section);
        $this->row_group_field = $section->rowGroupField();
        $this->orderable_aliases = $section->orderableAliases();
        $this->authorized_fields = $section->columns();
    }

    public function actions(): AdminListActions
    {
        return $this->actions;
    }

    /** @return Collection<int|string, array<string, mixed>|string> */
    public function authorizedFields(): Collection
    {
        return $this->authorized_fields;
    }

    /**
     * Whether rows get a checkbox and the bulk bar: selection only feeds the bulk
     * delete, so it also needs the `delete` action.
     */
    public function isSelectable(): bool
    {
        return auth_user('admin')->action('selectable', $this->section)
            && auth_user('admin')->action('delete', $this->section);
    }

    /**
     * @param  iterable<object>  $articles
     * @return list<AdminListRow>
     */
    public function rows(iterable $articles): array
    {
        $rows = [];
        $previous = '';
        $projection = new AdminListCellProjection($this->section, $this->authorized_fields);

        foreach ($articles as $article) {
            $group = $this->rowGroupOf($article);

            $rows[] = new AdminListRow(
                article: $article,
                cells: $projection->cells($article),
                rowGroup: $group,
                opensRowGroup: $group !== null && $group !== $previous && ! $this->rowGroupsSuppressed(),
            );

            $previous = $group ?? '';
        }

        return $rows;
    }

    public function getHeaderItemLabel(array|string $_item, int|string $_code): string
    {
        $itemProperty = is_array($_item) ? (string) $_code : $_item;
        $full_label_path = 'admin.label.'.$itemProperty;

        return (Lang::has($full_label_path)) ? trans($full_label_path) : ucwords(str_replace('_', ' ', $itemProperty));
    }

    /**
     * Whether the header draws a sort link for this alias.
     *
     * The answer comes from the section configuration, the one module that decides
     * which aliases are orderable: `AdminListOrder` validates the request against
     * the same set, so a rendered link cannot name an ordering the query rejects.
     */
    public function isOrderable(int|string $alias): bool
    {
        return array_key_exists((string) $alias, $this->orderable_aliases);
    }

    /**
     * @return 'asc'|'desc'|null
     */
    public function sortDirection(int|string $alias): ?string
    {
        return $this->order()->directionOf((string) $alias);
    }

    public function sortRank(int|string $alias): ?int
    {
        return $this->order()->rankOf((string) $alias);
    }

    public function activeFilterCount(): int
    {
        return $this->section->searchableFields()
            ->keys()
            ->filter(fn (int|string $key): bool => request()->filled((string) $key))
            ->count();
    }

    /**
     * The rows per page the current request asks for, or the configured default.
     *
     * Only one of the offered sizes is honoured, so the query and the selector
     * always agree and no request can load the whole table.
     */
    public function pageSize(): int
    {
        $requested = filter_var(request()->get('per_page'), FILTER_VALIDATE_INT);

        return in_array($requested, self::PAGE_SIZE_OPTIONS, true)
            ? $requested
            : (int) config('eraCms.admin.list.item_per_pages');
    }

    /**
     * @return list<int>
     */
    public function pageSizeOptions(): array
    {
        return self::PAGE_SIZE_OPTIONS;
    }

    public function deleteMessageFor(string $record): string
    {
        $message = $this->section->deleteMessage();

        return $message !== '' ? $message : trans('admin.list.delete_record', ['record' => $record]);
    }

    private function order(): AdminListOrder
    {
        return $this->order ??= AdminListOrder::resolve($this->section, request());
    }

    private function rowGroupOf(object $article): ?string
    {
        if ($this->row_group_field === '') {
            return null;
        }

        return (string) $article->{$this->row_group_field};
    }

    /**
     * A request that imposes its own ordering scatters the groups, so no row opens one.
     */
    private function rowGroupsSuppressed(): bool
    {
        return $this->order()->isRequested();
    }
}
