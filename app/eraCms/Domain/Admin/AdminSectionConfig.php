<?php

namespace App\eraCms\Domain\Admin;

use App\eraCms\Admin\AdminForm;
use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Dictionary\ListFieldType;
use App\eraCms\Domain\Admin\Service\AdminSectionResolver;
use App\eraCms\Tools\Media\MediaUploadConstraints;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use UnexpectedValueException;

/**
 * The configuration of one admin section, as a type.
 *
 * `config/eraCms/admin/list.php` declares every section as a nested array. This
 * is the module that answers the list, form and search configuration questions.
 * The modals receive a projection of it, `forModal()`, never the whole array.
 */
final readonly class AdminSectionConfig
{
    /**
     * @param  array<string, mixed>  $values
     */
    private function __construct(
        public string $section,
        private array $values,
    ) {}

    /**
     * @param  array<string, mixed>  $values
     */
    public static function fromArray(array $values, string $section = ''): self
    {
        return new self($section, $values);
    }

    public static function forSection(string $section): ?self
    {
        $sections = config('eraCms.admin.list.section', []);
        $values = $sections[$section] ?? null;

        if (! is_array($values) || ! isset($values['model'])) {
            return null;
        }

        return new self($section, $values);
    }

    public function modelName(): string
    {
        return (string) ($this->values['model'] ?? '');
    }

    public function title(): string
    {
        return (string) ($this->values['title'] ?? '');
    }

    /**
     * The dashboard group the section's card belongs to: its `section` value, or `cms`
     * when the value is missing or blank.
     */
    public function dashboardSection(): string
    {
        $dashboardSection = $this->values['section'] ?? null;

        return is_string($dashboardSection) && filled($dashboardSection) ? $dashboardSection : 'cms';
    }

    /**
     * Whether the dashboard and the sidebar skip the section, wherever it is listed: on its own or
     * as a `menu.top-bar.submodel` entry. Like {@see DashboardGroup::isHidden()}, it never disables
     * or authorizes the section.
     */
    public function isHidden(): bool
    {
        return (bool) ($this->values['hidden'] ?? false);
    }

    public function label(): string
    {
        return AdminSectionResolver::label(strtolower(Str::plural($this->modelName())), $this->title());
    }

    /**
     * The columns the current admin user may see.
     *
     * The Row Group field may be declared among them; it names the grouping,
     * it is not a column, so it is not one of these.
     *
     * @return Collection<int|string, array<string, mixed>|string>
     */
    public function columns(): Collection
    {
        return cmsUserValidateActionRoles($this->fields())
            ->reject(fn (array|string $field): bool => $this->isRowGroupField($field));
    }

    public function rowGroupField(): string
    {
        return (string) ($this->values['group_by_separator_field'] ?? '');
    }

    /**
     * The orderable aliases the current admin user may see, mapped to the column
     * each one sorts on. A field closed to the user is not sortable either, and
     * neither is the Row Group field, which no header ever offers.
     *
     * This is the single source the list header draws its sort links from, so a
     * rendered link is by construction a link `AdminListOrder::resolve()` accepts.
     *
     * @return array<string, string>
     */
    public function orderableAliases(): array
    {
        return $this->orderableAliasesForFields($this->columns());
    }

    /**
     * Declared orderable aliases, without the current operator’s column restrictions.
     *
     * @return array<string, string>
     */
    public function configuredOrderableAliases(): array
    {
        return $this->orderableAliasesForFields($this->fields());
    }

    /**
     * @param  iterable<int|string, mixed>  $fields
     * @return array<string, string>
     */
    private function orderableAliasesForFields(iterable $fields): array
    {
        $aliases = [];

        foreach ($fields as $alias => $field) {
            if (! is_array($field) || ! ($field['orderable'] ?? false)) {
                continue;
            }

            $aliases[(string) $alias] = (string) ($field['order_field'] ?? $field['field'] ?? $alias);
        }

        return $aliases;
    }

    /**
     * @return list<string>
     */
    public function defaultOrderColumns(): array
    {
        $configured = (string) ($this->values['orderBy'] ?? 'id');

        return array_values(array_filter(array_map('trim', explode(',', $configured))));
    }

    /**
     * @return 'asc'|'desc'
     *
     * @throws UnexpectedValueException When the section configures any other direction.
     */
    public function defaultOrderDirection(): string
    {
        $configured = $this->values['orderType'] ?? 'asc';
        $direction = is_string($configured) ? strtolower($configured) : null;

        if ($direction !== 'asc' && $direction !== 'desc') {
            throw new UnexpectedValueException(
                'Invalid orderType ['.(is_scalar($configured) ? $configured : get_debug_type($configured))."] for admin section [{$this->section}]."
            );
        }

        return $direction;
    }

    public function actionSetting(string $action): mixed
    {
        return data_get($this->values['actions'] ?? [], $action);
    }

    /**
     * @return Collection<string, mixed> Search Fields allowed for the current admin operator.
     */
    public function searchableFields(): Collection
    {
        return cmsUserValidateActionRoles($this->configuredSearchableFields());
    }

    /**
     * @return array<string, mixed>
     */
    public function configuredSearchableFields(): array
    {
        return (array) ($this->values['field_searchable'] ?? []);
    }

    /**
     * @return array<string, mixed>
     */
    public function exportableFields(): array
    {
        $fields = $this->values['field_exportable'] ?? [];

        return is_array($fields) ? $fields : [];
    }

    /**
     * @return array<int, string>|null
     */
    public function exportRelations(): mixed
    {
        return $this->values['with_exportable'] ?? null;
    }

    /**
     * @return array<int, string>|null
     */
    public function additionalSelect(): mixed
    {
        return $this->values['addSelect'] ?? null;
    }

    /**
     * @return array{query: mixed, field: string}|null
     */
    public function selectSubquery(): mixed
    {
        return $this->values['selectSub'] ?? null;
    }

    /**
     * @return array<int, string>|null
     */
    public function relationCounts(): mixed
    {
        return $this->values['withCount'] ?? null;
    }

    public function whereFilter(): ?string
    {
        return $this->values['whereFilter'] ?? null;
    }

    public function joinTable(): string
    {
        return trim($this->values['joinTable'] ?? '');
    }

    /** Explicit null keys override the defaults, just as in the configured join. */
    public function joinForeignKey(): ?string
    {
        return data_get($this->values, 'foreignJoinKey', 'id');
    }

    public function joinLocalKey(): ?string
    {
        return data_get($this->values, 'localJoinKey', Str::singular($this->values['joinTable'] ?? '').'_id');
    }

    /**
     * @return array<int, string>|null
     */
    public function joinFields(): ?array
    {
        return $this->values['joinFields'] ?? null;
    }

    /** @return array<int, string> */
    public function configuredRelations(): array
    {
        return data_get($this->values, 'withRelation', []);
    }

    /**
     * Query relations use every configured field, including role-restricted columns.
     *
     * @return array<int, mixed>
     */
    public function fieldRelations(string $property): array
    {
        return collect($this->fields())->where('type', $property)->pluck($property)->all();
    }

    /**
     * @return list<string> Configured action link parameters, excluding reserved Search Fields.
     */
    public function listQueryStringParameters(): array
    {
        $parameters = $this->configuredListQueryStringParameters();
        if ($parameters === []) {
            return [];
        }

        $reserved = array_diff_key($this->configuredSearchableFields(), $this->searchableFields()->all());

        return array_values(array_diff($parameters, array_keys($reserved)));
    }

    /**
     * @return array<int, string>
     */
    private function configuredListQueryStringParameters(): array
    {
        $parameters = $this->values['list_query_string_parameters'] ?? [];

        return is_array($parameters) ? $parameters : [];
    }

    /**
     * @return array<int, string>|string|null
     */
    public function roles(): array|string|null
    {
        if (! array_key_exists('roles', $this->values)) {
            return null;
        }

        $roles = $this->values['roles'];

        if (! is_array($roles) && ! is_string($roles)) {
            throw new UnexpectedValueException(
                "Invalid roles configuration for admin section [{$this->section}]."
            );
        }

        return $roles;
    }

    /**
     * The configured roles, rejecting a list that holds anything but role names. Kept apart from
     * `roles()` so configuration inspection is strict without changing the authorization checks.
     *
     * @return array<int, string>|string|null
     *
     * @throws UnexpectedValueException When `roles` is neither a list of role names nor a single role name.
     */
    public function roleNames(): array|string|null
    {
        $configured = $this->values['roles'] ?? null;

        if (is_array($configured) && ! array_all($configured, fn (mixed $role): bool => is_string($role))) {
            throw new UnexpectedValueException(
                "Invalid roles configuration for admin section [{$this->section}]."
            );
        }

        return $this->roles();
    }

    /**
     * The section's Text Revision settings, or null when it does not offer the feature:
     * the roles that see it and the text fields it revises.
     *
     * @return array{roles: list<string>, fields: list<string>}|null
     */
    public function textRevision(): ?array
    {
        $values = $this->values['text_revision'] ?? null;

        if (! is_array($values)) {
            return null;
        }

        return [
            'roles' => array_values((array) ($values['roles'] ?? [])),
            'fields' => array_values((array) ($values['fields'] ?? [])),
        ];
    }

    /**
     * The section's Placeholder Content settings, or null when it does not offer the feature:
     * the roles that see it and the optional text fields it fills besides the required ones.
     *
     * @return array{roles: list<string>, fields: list<string>}|null
     */
    public function placeholderContent(): ?array
    {
        $values = $this->values['placeholder_content'] ?? null;

        if (! is_array($values)) {
            return null;
        }

        return [
            'roles' => array_values((array) ($values['roles'] ?? [])),
            'fields' => array_values((array) ($values['fields'] ?? [])),
        ];
    }

    /**
     * The section's SEO Suggestion settings, or null when it does not offer the feature:
     * the fields its suggestions are drawn from and the roles that see it (null: every role
     * that reaches the section).
     *
     * @return array{fields: list<string>, roles: list<string>|null}|null
     */
    public function seoSuggestion(): ?array
    {
        $values = $this->values['seo_suggestion'] ?? null;
        $fields = is_array($values) ? array_values(array_filter((array) ($values['fields'] ?? []), is_string(...))) : [];

        if ($fields === []) {
            return null;
        }

        return [
            'fields' => $fields,
            'roles' => isset($values['roles']) ? array_values((array) $values['roles']) : null,
        ];
    }

    /**
     * @return list<string>
     */
    public static function sectionsWithSeoSuggestion(): array
    {
        return array_values(array_filter(
            array_keys((array) config('eraCms.admin.list.section')),
            fn (string $key): bool => self::forSection($key)?->seoSuggestion() !== null,
        ));
    }

    /**
     * The roles allowed to pick the section's records from another form, without managing them:
     * `select_roles`, or the section roles when it is not set.
     *
     * @return array<int, string>|string|null
     */
    public function selectRoles(): array|string|null
    {
        return $this->values['select_roles'] ?? $this->roles();
    }

    public function deleteMessage(): string
    {
        return (string) ($this->values['deleteMessage'] ?? '');
    }

    public function editTemplate(): string
    {
        return (string) ($this->values['editTemplate'] ?? 'admin.edit');
    }

    public function viewTemplate(): string
    {
        return (string) ($this->values['viewTemplate'] ?? 'admin.view');
    }

    public function customListHeader(): ?string
    {
        $component = $this->values['list_custom_header'] ?? null;

        return is_string($component) && $component !== '' ? $component : null;
    }

    public function apiEnabled(): bool
    {
        return ($this->values['api'] ?? true) !== false;
    }

    /**
     * The fieldspec keys (plus `created_at` / `updated_at`) the Admin API never serves
     * for this section, on top of the model's `$hidden` (`api_hidden`, none when absent).
     *
     * @return list<string>
     */
    public function apiHidden(): array
    {
        return array_values(array_map(strval(...), (array) ($this->values['api_hidden'] ?? [])));
    }

    /**
     * Whether the section refuses every write route, whatever its `actions` say (`read_only`, false when absent).
     */
    public function isReadOnly(): bool
    {
        return ($this->values['read_only'] ?? false) === true;
    }

    public function showBlock(): bool
    {
        return ($this->values['showBlock'] ?? null) == 1;
    }

    public function showSeo(): bool
    {
        return ($this->values['showSeo'] ?? null) == 1;
    }

    public function showMedia(): bool
    {
        return ($this->values['showMedia'] ?? null) == 1;
    }

    public function showMediaCategory(): bool
    {
        return ($this->values['showMediaCategory'] ?? null) == 1;
    }

    public function showMediaDoc(): bool
    {
        return ($this->values['showMediaDoc'] ?? null) == 1;
    }

    public function showMediaImages(): bool
    {
        return ($this->values['showMediaImages'] ?? null) == 1;
    }

    /**
     * The files the Media tab accepts: only the kinds whose list the section shows, so no upload lands in a hidden list.
     */
    public function mediaUploadConstraints(): MediaUploadConstraints
    {
        return match (true) {
            $this->showMediaImages() && ! $this->showMediaDoc() => MediaUploadConstraints::images(),
            $this->showMediaDoc() && ! $this->showMediaImages() => MediaUploadConstraints::documents(),
            default => MediaUploadConstraints::mixed(),
        };
    }

    public function showMediaCropper(): bool
    {
        return (bool) ($this->values['showMediaCropper'] ?? null);
    }

    /**
     * @return array<string, int|string>|null
     */
    public function mediaCropper(): ?array
    {
        return $this->values['mediaCropper'] ?? null;
    }

    /**
     * Tabs may be disabled with a falsy value, as in the existing form configuration.
     *
     * @return array<string, array<string, mixed>>|mixed
     */
    public function tabs(): mixed
    {
        return data_get($this->values, 'tabs', []);
    }

    /**
     * The configured tabs whose panel renders a field on the record (AdminForm::rendersFieldsOf()):
     * a tab with none is left out, trigger and panel.
     *
     * @return array<string, array{title: string, icon: string, context: string}>
     */
    public function tabsFor(Model&HasFieldSpec $record): array
    {
        $fieldSpec = $record->getFieldSpec();

        return array_filter(
            $this->tabs() ?: [],
            fn (array $tab): bool => AdminForm::rendersFieldsOf($tab['context'], $fieldSpec, $record),
        );
    }

    /**
     * @return list<array{context: string, title: string, icon: string}>
     */
    private function modalTabs(): array
    {
        return array_values(array_map(fn (array $tab): array => [
            'context' => $tab['context'],
            'title' => trans('admin.label.'.$tab['title']),
            'icon' => $tab['icon'],
        ], $this->tabs() ?: []));
    }

    public function hasRelations(): bool
    {
        return array_key_exists('relations', $this->values);
    }

    /** @return array<string, array<string, mixed>> */
    public function relations(): array
    {
        return $this->values['relations'] ?? [];
    }

    public function helpTitle(): ?string
    {
        return data_get($this->values, 'help.title');
    }

    public function helpMessage(): ?string
    {
        return data_get($this->values, 'help.message');
    }

    /**
     * @return array{section: string, title: string, model: string, showSeo: bool, tabs: list<array{context: string, title: string, icon: string}>, modal: array<string, mixed>|null}
     */
    public function forModal(): array
    {
        return [
            'section' => $this->section,
            'title' => $this->title(),
            'model' => $this->modelName(),
            'showSeo' => $this->showSeo(),
            'tabs' => $this->modalTabs(),
            'modal' => $this->values['modal'] ?? null,
        ];
    }

    /**
     * @return array<int|string, mixed>
     */
    private function fields(): array
    {
        $fields = $this->values['field'] ?? [];

        return is_array($fields) ? $fields : [];
    }

    private function isRowGroupField(array|string $field): bool
    {
        return data_get($field, 'type') === ListFieldType::GROUP_BY_SEPARATOR->value;
    }
}
