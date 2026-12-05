<?php

namespace App\eraCms\Admin;

use App\eraCms\Admin\Decorators\AdminListExtraHeader;
use App\eraCms\Admin\Dictionary\ExportFormatType;
use App\eraCms\Admin\Dictionary\ListMobileRole;
use App\eraCms\Admin\Dictionary\ListRowAction;
use App\eraCms\Admin\Dictionary\SearchFieldType;
use App\eraCms\Admin\Helpers\AdminListCell;
use App\eraCms\Admin\Helpers\AdminListRow;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Domain\Admin\PlaceholderContent\PlaceholderContentSection;
use App\eraCms\Domain\Admin\Service\Impersonator;
use App\eraCms\Tools\IconSet;
use App\Models\AdminUser;
use App\Models\User;
use App\View\Components\Ui\Selectable;
use App\View\Components\Ui\Suggestable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Lang;

final readonly class AdminListData
{
    public function __construct(private AdminSectionConfig $section, private AdminList $list) {}

    /**
     * @param  LengthAwarePaginator<int, Model>  $articles
     * @return array<string, mixed>
     */
    public function toArray(LengthAwarePaginator $articles): array
    {
        $header = new AdminListExtraHeader($this->section);
        $actionQueryKeys = $this->section->listQueryStringParameters();

        return [
            'section' => ['key' => $this->section->section, 'label' => $this->section->label()],
            'presentation' => [
                'actionLabels' => (bool) config('eraCms.admin.option.list.show-labels'),
                'booleanIcons' => (bool) config('eraCms.admin.option.list.show-bool-icons'),
                'booleanLabels' => (bool) config('eraCms.admin.option.list.show-bool-labels'),
                'iconSet' => app(IconSet::class)->current(),
            ],
            'search' => ['fields' => $this->searchFields(), 'activeCount' => $this->list->activeFilterCount()],
            'columns' => $this->list->authorizedFields()->map(fn (array|string $field, int|string $key): array => [
                'key' => is_array($field) ? (string) $key : $field,
                'label' => $this->list->getHeaderItemLabel($field, $key),
                'type' => (string) data_get($field, 'type', 'text'),
                'class' => (string) (data_get($field, 'class') ?? (data_get($field, 'field') === 'sort' ? config('eraCms.admin.option.sort.list-class') : '')),
                'mobile' => ListMobileRole::forColumn($field, $key)->value,
                'orderable' => $this->list->isOrderable($key),
                'sortDirection' => $this->list->sortDirection($key),
                'sortRank' => $this->list->sortRank($key),
            ])->values()->all(),
            'selectable' => $this->list->isSelectable(),
            'actions' => $this->pageActions($actionQueryKeys),
            'placeholderContent' => PlaceholderContentSection::forSection($this->section->section)?->listDialog(),
            'rows' => array_map(fn (AdminListRow $row): array => $this->row($row, $actionQueryKeys), $this->list->rows($articles)),
            'extensions' => ['header' => $header->exists() ? [
                'kind' => 'blade',
                'html' => Blade::render('<x-dynamic-component :component="$component" />', [
                    'component' => $header->componentName(), 'sectionConfig' => $this->section,
                    'section' => $this->section->section, 'model' => $this->section->modelName(),
                    'list' => $this->list, 'articles' => $articles,
                ]),
            ] : null],
            'pagination' => [
                'total' => $articles->total(), 'perPage' => $articles->perPage(),
                'currentPage' => $articles->currentPage(), 'lastPage' => $articles->lastPage(),
                'from' => $articles->firstItem(), 'to' => $articles->lastItem(),
                'pageSizes' => $this->list->pageSizeOptions(),
            ],
        ];
    }

    /**
     * @param  list<string>  $actionQueryKeys
     * @return array<string, mixed>
     */
    private function row(AdminListRow $row, array $actionQueryKeys): array
    {
        $id = (string) $row->article->getKey();
        $actions = [];
        foreach ($this->list->actions()->permitted() as $action) {
            if ($action === ListRowAction::Impersonate
                && ! (($row->article instanceof AdminUser || $row->article instanceof User) && app(Impersonator::class)->canStart($row->article))) {
                continue;
            }
            $actions[] = $this->rowAction($action, $row->article, $actionQueryKeys);
        }

        return [
            'id' => $id, 'label' => $row->recordLabel(),
            'cells' => array_map(fn (AdminListCell $cell): array => $cell->data, $row->cells),
            'actions' => $actions,
            'deleteMessage' => $this->list->actions()->allows('delete') ? $this->list->deleteMessageFor($row->recordLabel()) : null,
            'group' => $row->rowGroup, 'opensGroup' => $row->opensRowGroup,
        ];
    }

    /** @return list<array<string, mixed>> */
    private function searchFields(): array
    {
        return $this->section->searchableFields()->map(function (array $field, string $key): array {
            $type = SearchFieldType::fromField($field);
            $value = request()->input($key);
            $value = is_scalar($value) ? (string) $value : null;
            $options = [];
            $suggestUrl = null;
            $enhanced = $type === SearchFieldType::SUGGEST;
            $placeholder = trans('admin.label.'.($field['label'] ?? $key));

            if (in_array($type, [SearchFieldType::SELECT, SearchFieldType::NULL_CHECK, SearchFieldType::RELATION], true)) {
                $select = new Selectable($key, collect($field), $value, getAdminModelFromString($this->section->modelName()));
                $enhanced = (bool) preg_match('/(?:^|\s)(?:selectize|selectizemulti|suggest-remote)(?:\s|$)/', $select->class);
                $placeholder = $select->placeholder();
                $literal = ($field['options_from'] ?? null) === 'distinct';
                foreach ($select->items() as $optionKey => $option) {
                    $static = $type !== SearchFieldType::RELATION;
                    $label = $static ? (string) $option : (string) $option->{$select->caption};
                    $options[] = ['value' => (string) ($static ? $optionKey : $option->{$select->value}), 'label' => $static && ! $literal && Lang::has('admin.label.'.$label) ? trans('admin.label.'.$label) : $label];
                }
            } elseif ($type === SearchFieldType::SUGGEST) {
                $selected = new Suggestable($key, $this->section->section, collect($field), $value)->selectedOption();
                if ($selected !== null) {
                    $options[] = ['value' => (string) $selected['id'], 'label' => (string) $selected['value']];
                }
                $suggestUrl = route('admin.api.suggest', ['section' => $this->section->section, 'field' => $key]);
            }

            return [
                'key' => $key, 'type' => $type->value,
                'label' => trans('admin.label.'.($field['label'] ?? $key)),
                'class' => (string) ($field['class'] ?? 'col-span-12 sm:col-span-1'),
                'value' => $value, 'options' => $options, 'suggestUrl' => $suggestUrl,
                'enhanced' => $enhanced, 'placeholder' => $placeholder,
            ];
        })->values()->all();
    }

    /**
     * @param  list<string>  $actionQueryKeys
     * @return array{key: string, label: string, mode: string, method: string, url: string, icon: string, mutation?: array{url: string, method: string}}
     */
    private function rowAction(ListRowAction $action, Model $article, array $actionQueryKeys): array
    {
        $id = (string) $article->getKey();
        $segment = $action === ListRowAction::Copy ? '/duplicate' : '/'.$action->value;
        $modal = in_array($action, [ListRowAction::EditModal, ListRowAction::CopyModal], true);
        $url = match ($action) {
            ListRowAction::Delete => route('admin.api.delete', ['section' => $this->section->section, 'id' => $id]),
            ListRowAction::Impersonate => ma_get_admin_impersonate_url($article),
            ListRowAction::ResendNotification => route('admin_order_resend_notification', ['section' => 'orders', 'id' => $id]),
            default => $modal
                ? route($action === ListRowAction::EditModal ? 'admin.crud.edit' : 'admin.crud.duplicate', ['model' => $this->section->modelName(), 'id' => $id, 'section' => $this->section->section])
                : ma_get_admin_section_url($segment, $this->section->section, $actionQueryKeys, $id),
        };

        return [
            'key' => $action->value, 'label' => trans('admin.label.'.match ($action) {
                ListRowAction::EditModal => 'edit',
                ListRowAction::CopyModal => 'copy',
                default => $action->value,
            }),
            'mode' => $modal ? 'modal' : 'link',
            'method' => match ($action) {
                ListRowAction::Delete => 'DELETE',
                ListRowAction::Copy, ListRowAction::CopyModal, ListRowAction::Impersonate, ListRowAction::ResendNotification => 'POST',
                default => 'GET',
            },
            'url' => $url,
            'icon' => match ($action) {
                ListRowAction::Delete => 'trash',
                ListRowAction::View => 'eye',
                ListRowAction::Impersonate => 'users',
                ListRowAction::ResendNotification => 'envelope',
                ListRowAction::EditModal => 'pencil-alt',
                ListRowAction::CopyModal => 'copy',
                default => $action->value,
            },
            ...($action === ListRowAction::Delete ? ['mutation' => [
                'url' => route('admin.api.delete', ['section' => $this->section->section, 'id' => $id]), 'method' => 'DELETE',
            ]] : []),
        ];
    }

    /**
     * @param  list<string>  $actionQueryKeys
     * @return list<array<string, mixed>>
     */
    private function pageActions(array $actionQueryKeys): array
    {
        $actions = [];
        foreach (['create', 'create-modal', 'export'] as $action) {
            if (! auth_user('admin')->action($action, $this->section)) {
                continue;
            }
            if ($action === 'export') {
                if ($this->section->exportableFields() !== []) {
                    foreach (ExportFormatType::cases() as $format) {
                        $actions[] = ['key' => 'export-'.$format->value, 'label' => trans($format->translationKey()), 'mode' => 'link', 'method' => 'GET', 'url' => ma_get_admin_section_url('/exportlist', $this->section->section, $this->exportQueryKeys(), $format->value)];
                    }
                }

                continue;
            }
            $modal = $action === 'create-modal';
            $actions[] = ['key' => $action, 'label' => trans('admin.label.new'), 'mode' => $modal ? 'modal' : 'link', 'method' => $modal ? 'POST' : 'GET', 'url' => $modal
                ? route('admin.crud.create', ['model' => $this->section->modelName(), 'section' => $this->section->section])
                : ma_get_admin_section_url('/create', $this->section->section, $actionQueryKeys)];
        }

        return $actions;
    }

    /** @return list<string> */
    private function exportQueryKeys(): array
    {
        return [...$this->section->searchableFields()->keys()->all(), 'orderBy', 'orderType'];
    }
}
