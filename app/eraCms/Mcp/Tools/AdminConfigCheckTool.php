<?php

namespace App\eraCms\Mcp\Tools;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Domain\Admin\DashboardGroup;
use App\eraCms\Domain\Admin\Service\AdminSectionResolver;
use App\eraCms\Searchable\SearchService;
use App\Models\AdminUser;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use UnexpectedValueException;

#[Name('admin_config_check')]
#[IsReadOnly]
#[Description('Check the admin entries in config/eraCms/admin/list.php (`section` key, including the `menu.top-bar.submodel` items of top-bar entries) for an unknown Dashboard Group or `visible_if` predicate, invalid `roles`, and visible menu entries with an unknown `route`, missing destination or missing `icon`. For Admin Sections with a model, check declared `orderable` columns against the database schema and list query configuration (`unorderable_column`). Returns one finding per problem; an empty list means none.')]
class AdminConfigCheckTool extends Tool
{
    /**
     * The flags NavigationBaseComponent::getMenuItems() filters on: the dashboard, top bar and tool menu
     * render each such entry through resolveUrl() and read its `icon` unguarded.
     */
    private const array MENU_FLAGS = ['menu.home', 'menu.top-bar.show', 'menu.tool.show'];

    public function handle(Request $request): ResponseFactory
    {
        $findings = [];
        $columnsByConnectionAndTable = [];

        foreach (config('eraCms.admin.list.section', []) as $key => $entry) {
            array_push(
                $findings,
                ...$this->checkRoles($key, $entry),
                ...$this->checkVisibilityPredicate($key, $entry),
                ...$this->checkGroup($key, $entry),
                ...$this->checkOrderableColumns($key, $entry, $columnsByConnectionAndTable),
            );

            if ($this->isShownInMenu($entry)) {
                array_push($findings, ...$this->checkDestination($key, $entry), ...$this->checkIcon($key, $entry));
            }

            if (data_get($entry, 'menu.top-bar.show')) {
                foreach (data_get($entry, 'menu.top-bar.submodel') ?? [] as $submodelKey => $submodel) {
                    $submodelPath = "{$key}.{$submodelKey}";
                    $submodel = AdminSectionResolver::submenuEntry($submodelKey, $submodel);

                    array_push(
                        $findings,
                        ...$this->checkRoles($submodelPath, $submodel),
                        ...$this->checkVisibilityPredicate($submodelPath, $submodel),
                        ...$this->checkIcon($submodelPath, $submodel),
                    );
                }
            }
        }

        return Response::structured(['findings' => $findings]);
    }

    /**
     * @return array<string, never>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return list<array{key: string, check: string, message: string}>
     */
    private function checkRoles(string $key, array $entry): array
    {
        try {
            AdminSectionConfig::fromArray($entry, $key)->roleNames();
        } catch (UnexpectedValueException) {
            return [$this->finding($key, 'invalid_roles', '`roles` must be a list of role names or a single role name.')];
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return list<array{key: string, check: string, message: string}>
     */
    private function checkVisibilityPredicate(string $key, array $entry): array
    {
        $predicate = $entry['visible_if'] ?? null;

        if ($predicate === null || (is_string($predicate) && method_exists(AdminUser::class, $predicate))) {
            return [];
        }

        return [$this->finding($key, 'unknown_visibility_predicate', 'AdminUser defines no `visible_if` method `'.$this->printableValue($predicate).'`: the entry is hidden from every operator.')];
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return list<array{key: string, check: string, message: string}>
     */
    private function checkGroup(string $key, array $entry): array
    {
        $group = AdminSectionConfig::fromArray($entry, $key)->dashboardSection();

        return DashboardGroup::find($group) !== null
            ? []
            : [$this->finding($key, 'unknown_group', 'No Dashboard Group `'.$group.'` is declared under `groups`: dashboard and sidebar show the raw key.')];
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return list<array{key: string, check: string, message: string}>
     */
    private function checkDestination(string $key, array $entry): array
    {
        ['source' => $source, 'value' => $value] = AdminSectionResolver::destination($entry);

        if ($source === 'route') {
            return is_string($value) && Route::has($value)
                ? []
                : [$this->finding($key, 'unknown_route', 'No route is named `'.$this->printableValue($value).'`.')];
        }

        if ($source === 'model' && blank($value)) {
            return [$this->finding($key, 'missing_destination', 'The entry is shown in a menu but has no `model`, `route` or `extra_url` to link to.')];
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return list<array{key: string, check: string, message: string}>
     */
    private function checkIcon(string $key, array $entry): array
    {
        return blank($entry['icon'] ?? null)
            ? [$this->finding($key, 'missing_icon', 'The entry is shown in a menu but has no `icon`.')]
            : [];
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    private function isShownInMenu(array $entry): bool
    {
        return collect(self::MENU_FLAGS)->contains(fn (string $flag): bool => (bool) data_get($entry, $flag));
    }

    /**
     * @param  array<string, mixed>  $entry
     * @param  array<string, array<string, list<string>>>  $columnsByConnectionAndTable
     * @return list<array{key: string, check: string, message: string}>
     */
    private function checkOrderableColumns(string $key, array $entry, array &$columnsByConnectionAndTable): array
    {
        $section = AdminSectionConfig::fromArray($entry, $key);
        $aliases = $section->configuredOrderableAliases();
        if ($aliases === [] || $section->modelName() === '') {
            return [];
        }

        $sortable = $this->sortableColumns($section, $entry, $columnsByConnectionAndTable);
        $findings = [];
        foreach ($aliases as $alias => $column) {
            if (! in_array($column, $sortable, true)) {
                $findings[] = $this->finding($section->section, 'unorderable_column', __('mcp.admin_config_check.unorderable_column', [
                    'alias' => $alias,
                    'column' => $column,
                ]));
            }
        }

        return $findings;
    }

    /**
     * The SELECT projection can resolve a shared column, and a translated sort can add a join
     * that makes a WHERE filter ambiguous. Let the database resolve both without fetching rows.
     *
     * @param  array<string, mixed>  $entry
     */
    private function canSortJoinedColumn(Model $model, array $entry, string $key, string $column): bool
    {
        $section = AdminSectionConfig::fromArray(['orderBy' => $column] + $entry, $key);
        $query = new SearchService($model, $section)->handle(new HttpRequest);

        try {
            $query->toBase()->limit(0)->get();
        } catch (QueryException) {
            return false;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $entry
     * @param  array<string, array<string, list<string>>>  $columnsByConnectionAndTable
     * @return list<string>
     */
    private function sortableColumns(AdminSectionConfig $section, array $entry, array &$columnsByConnectionAndTable): array
    {
        try {
            $model = getAdminModelFromString($section->modelName());
        } catch (InvalidArgumentException) {
            return [];
        }

        $translated = $model->translatedAttributes ?? [];
        $sortable = $translated;
        $connection = $model->getConnection();
        $unqualifiedColumns = [];
        foreach (array_filter([$model->getTable(), $section->joinTable()]) as $table) {
            $columns = $this->tableColumns($connection, $table, $columnsByConnectionAndTable);
            array_push($unqualifiedColumns, ...$columns);
            array_push($sortable, ...array_map(fn (string $column): string => "{$table}.{$column}", $columns));
        }

        foreach ($section->relationCounts() ?? [] as $relation) {
            $parts = preg_split('/ as /i', $relation, 2);
            $sortable[] = $parts[1] ?? Str::snake($relation.'_count');
        }

        if ($subquery = $section->selectSubquery()) {
            $sortable[] = $subquery['field'];
        }

        array_push($sortable, ...$unqualifiedColumns);
        if ($section->joinTable() !== '') {
            $shared = array_keys(array_filter(array_count_values($unqualifiedColumns), fn (int $count): bool => $count > 1));
            $needsQueryCheck = array_merge($translated, $shared);
            $declared = array_unique($section->configuredOrderableAliases());
            foreach (array_intersect($declared, $needsQueryCheck) as $column) {
                if (! $this->canSortJoinedColumn($model, $entry, $section->section, $column)) {
                    $sortable = array_values(array_diff($sortable, [$column]));
                }
            }
        }

        return $sortable;
    }

    /**
     * @param  array<string, array<string, list<string>>>  $columnsByConnectionAndTable
     * @return list<string>
     */
    private function tableColumns(Connection $connection, string $table, array &$columnsByConnectionAndTable): array
    {
        return $columnsByConnectionAndTable[$connection->getName()][$table] ??= $connection->getSchemaBuilder()->getColumnListing($table);
    }

    private function printableValue(mixed $value): string
    {
        return is_string($value) ? $value : get_debug_type($value);
    }

    /**
     * @return array{key: string, check: string, message: string}
     */
    private function finding(string $key, string $check, string $message): array
    {
        return ['key' => $key, 'check' => $check, 'message' => $message];
    }
}
