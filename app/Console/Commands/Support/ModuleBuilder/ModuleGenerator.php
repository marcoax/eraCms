<?php

namespace App\Console\Commands\Support\ModuleBuilder;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\Models\AdminUser;
use App\Models\Media;
use App\Models\Role;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Turns a module spec into the files of an admin CRUD module: the ones to create
 * and the new content of the shared ones it inserts into. It writes nothing.
 */
final class ModuleGenerator
{
    public const string SECTION_CONFIG = 'config/eraCms/admin/list.php';

    public const string INSTALL_DUMP = 'db/era_install.sql';

    public const array LABEL_FILES = ['it' => 'resources/lang/it/admin.php', 'en' => 'resources/lang/en/admin.php'];

    /**
     * Declares the tables holding a Cover Image, so a media in use is not deleted.
     *
     * @see Media::COVER_IMAGE_REFERENCES
     */
    public const string MEDIA_MODEL = 'app/Models/Media.php';

    private const string STUBS = 'stubs/eracms';

    public function __construct(private readonly string $basePath) {}

    /**
     * @param  string  $migrationTimestamp  the `Y_m_d_His` prefix of the migration file
     *
     * @throws ModuleSpecException listing every collision and missing anchor
     */
    public function plan(ModuleSpec $spec, string $migrationTimestamp): ModulePlan
    {
        $problems = [];
        $dump = $this->read(self::INSTALL_DUMP);
        $fields = $this->resolveRelatedKeys($spec->fields, $dump, $problems);

        $migrationName = $migrationTimestamp.'_create_'.$spec->table().'_table';
        $creates = [
            'database/migrations/'.$migrationName.'.php' => $this->migration($spec, $fields),
            'app/Models/'.$spec->entity.'.php' => $this->model($spec, $fields),
            'database/factories/'.$spec->entity.'Factory.php' => $this->factory($spec, $fields),
        ];

        if ($spec->builder) {
            $creates['app/eraCms/Builders/'.$spec->entity.'Builder.php'] = $this->stub(
                $spec->filtersByPublicationDate ? 'builder-publication-date' : 'builder',
                ['entity' => $spec->entity],
            );
        }

        $creates['tests/Feature/Admin/'.$spec->entity.'AdminTest.php'] = $this->adminTest($spec, $fields);

        $problems = [...$problems, ...$this->collisions($spec, $dump, array_keys($creates))];

        $modifies = [
            self::INSTALL_DUMP => $this->insertIntoDump($dump, $spec, $fields, $migrationName, $problems),
            self::SECTION_CONFIG => $this->insertSection($this->read(self::SECTION_CONFIG), $spec, $fields, $problems),
        ];

        $addedLabels = [];

        foreach (self::LABEL_FILES as $locale => $path) {
            if ($this->declaresKey($path, 'models', $spec->sectionKey())) {
                $problems[] = "The label admin.models.{$spec->sectionKey()} already exists in $path.";
                $content = $this->read($path);
            } else {
                $content = $this->insertLabel($this->read($path), $path, 'models', $spec->sectionKey(), $spec->labels[$locale], $problems);
            }

            foreach ($fields as $field) {
                if (! $this->declaresKey($path, 'label', $field->name)) {
                    $content = $this->insertLabel($content, $path, 'label', $field->name, $field->label($locale), $problems);
                    $addedLabels[] = ['locale' => $locale, 'key' => 'admin.label.'.$field->name, 'label' => $field->label($locale)];
                }
            }

            $modifies[$path] = $content;
        }

        if (in_array(ModuleFieldType::Image, array_column($fields, 'type'), true)) {
            $modifies[self::MEDIA_MODEL] = $this->insertCoverImageReference($this->read(self::MEDIA_MODEL), $spec->table(), $problems);
        }

        if ($problems !== []) {
            throw new ModuleSpecException($problems);
        }

        return new ModulePlan($spec, $fields, $creates, $modifies, $addedLabels);
    }

    /**
     * @param  list<ModuleField>  $fields
     * @param  list<string>  $problems
     * @return list<ModuleField>
     */
    private function resolveRelatedKeys(array $fields, string $dump, array &$problems): array
    {
        return array_map(function (ModuleField $field) use ($dump, &$problems): ModuleField {
            if ($field->referencedTable === null) {
                return $field;
            }

            if (! preg_match('/CREATE TABLE `'.preg_quote($field->referencedTable, '/').'` \(\n  `id` (\w+)\(/', $dump, $match)) {
                $problems[] = "The related table [$field->referencedTable] of [$field->name] is not in ".self::INSTALL_DUMP.', so its key type is unknown.';

                return $field;
            }

            return $field->withReferencedKey($match[1] === 'bigint');
        }, $fields);
    }

    /**
     * @param  list<string>  $createdPaths
     * @return list<string>
     */
    private function collisions(ModuleSpec $spec, string $dump, array $createdPaths): array
    {
        $problems = [];
        $table = $spec->table();

        if (class_exists('App\\Models\\'.$spec->entity) || is_file($this->path('app/Models/'.$spec->entity.'.php'))) {
            $problems[] = "The model class App\\Models\\$spec->entity already exists.";
        }

        foreach (glob($this->path('database/migrations/*.php')) ?: [] as $migration) {
            if (preg_match('/Schema::create\([\'"]'.preg_quote($table, '/').'[\'"]/', (string) file_get_contents($migration))) {
                $problems[] = "The table [$table] is already created by database/migrations/".basename($migration).'.';
            }
        }

        if (str_contains($dump, 'CREATE TABLE `'.$table.'` (')) {
            $problems[] = "The table [$table] already exists in ".self::INSTALL_DUMP.'.';
        }

        foreach ($createdPaths as $path) {
            if (is_file($this->path($path)) && ! str_starts_with($path, 'app/Models/')) {
                $problems[] = "The file [$path] already exists.";
            }
        }

        return $problems;
    }

    /**
     * @param  list<ModuleField>  $fields
     */
    private function migration(ModuleSpec $spec, array $fields): string
    {
        $columns = [];

        foreach ($fields as $field) {
            foreach ($field->migrationLines() as $line) {
                $columns[] = '            '.$line;
            }
        }

        return $this->stub('migration', ['table' => $spec->table(), 'columns' => implode(PHP_EOL, $columns)]);
    }

    /**
     * @param  list<ModuleField>  $fields
     */
    private function model(ModuleSpec $spec, array $fields): string
    {
        $builder = $spec->builder ? $spec->entity.'Builder' : 'EraCmsBuilder';
        $imports = [
            HasFieldSpec::class, DataTypeFactory::class, CheckBoxObject::class, 'App\\eraCms\\Builders\\'.$builder,
            'Database\\Factories\\'.$spec->entity.'Factory', UseEloquentBuilder::class, UseFactory::class, HasFactory::class, Model::class,
        ];
        $docProperties = [];
        $casts = [];
        $relations = [];
        $formLines = [];
        $traits = [];

        foreach ($fields as $field) {
            $imports = [...$imports, ...$field->formImports(), ...$field->modelImports()];
            $docProperties[] = $field->docProperty();
            $relations[] = $field->relationMethod();
            $traits[] = $field->modelTrait();
            $formLines[] = '            '.$field->formLine($spec->table());

            if ($field->cast() !== null) {
                $casts[] = "            '{$field->column()}' => '{$field->cast()}',";
            }
        }

        $casts[] = "            'is_active' => 'boolean',";
        $docProperties = array_values(array_filter($docProperties));
        $relations = array_values(array_filter($relations));
        $traits = array_values(array_unique(array_filter($traits)));

        return $this->stub('model', [
            'imports' => $this->imports($imports, 'App\\Models'),
            'docblock' => $docProperties === [] ? '' : '/**'.PHP_EOL.implode(PHP_EOL, array_map(fn (string $line): string => ' * '.$line, $docProperties)).PHP_EOL.' */'.PHP_EOL,
            'entity' => $spec->entity,
            'builder' => $builder,
            'traits' => $traits === [] ? '' : PHP_EOL.PHP_EOL.implode(PHP_EOL, array_map(fn (string $trait): string => "    use $trait;", $traits)),
            'fillable' => implode(PHP_EOL, array_map(fn (ModuleField $field): string => "        '{$field->column()}',", $fields)).PHP_EOL."        'is_active',",
            'casts' => implode(PHP_EOL, $casts),
            'relations' => $relations === [] ? '' : PHP_EOL.implode(PHP_EOL.PHP_EOL, $relations).PHP_EOL,
            'fieldspec' => implode(PHP_EOL, $formLines),
        ]);
    }

    /**
     * @param  list<ModuleField>  $fields
     */
    private function factory(ModuleSpec $spec, array $fields): string
    {
        $imports = ['App\\Models\\'.$spec->entity, Factory::class];
        $definition = [];

        foreach ($fields as $field) {
            if ($field->createsRelatedRecord()) {
                $imports[] = (string) $field->relatedModel();
            }

            $definition[] = "            '{$field->column()}' => {$field->factoryValue()},";
        }

        return $this->stub('factory', [
            'imports' => $this->imports($imports, 'Database\\Factories'),
            'entity' => $spec->entity,
            'definition' => implode(PHP_EOL, $definition),
        ]);
    }

    /**
     * @param  list<ModuleField>  $fields
     */
    private function adminTest(ModuleSpec $spec, array $fields): string
    {
        $imports = [AdminUser::class, 'App\\Models\\'.$spec->entity, Role::class, RefreshDatabase::class, WithoutMiddleware::class, Test::class, TestCase::class];
        $arrangements = [];
        $storePayload = [];
        $updatePayload = [];
        $storeMarker = null;
        $updateMarker = null;
        $storedValues = [];

        foreach ($fields as $field) {
            if ($field->relatedModel() !== null) {
                $imports[] = $field->relatedModel();
            }

            if ($field->testArrangement() !== null) {
                $arrangements[] = '        '.$field->testArrangement();
            }

            $stored = $field->payloadValue(updated: false);
            $updated = $field->payloadValue(updated: true);

            if ($stored !== null) {
                $storePayload[] = "            '{$field->column()}' => $stored,";
            }

            if ($updated !== null) {
                $updatePayload[] = "            '{$field->column()}' => $updated,";
            }

            if ($field->storedValueAssertion() !== null) {
                $storedValues[] = "            '{$field->column()}' => {$field->storedValueAssertion()},";
            }

            if ($storeMarker === null && $field->isPayloadMarker()) {
                $storeMarker = "            '{$field->column()}' => $stored,";
                $updateMarker = "            '{$field->column()}' => $updated,".PHP_EOL;
            }
        }

        $requiredKeys = array_map(
            fn (ModuleField $field): string => "'{$field->column()}'",
            array_values(array_filter($fields, fn (ModuleField $field): bool => $field->rejectsEmptyForm())),
        );

        return $this->stub('admin-test', [
            'imports' => $this->imports($imports, 'Tests\\Feature\\Admin'),
            'entity' => $spec->entity,
            'role' => var_export($spec->roles[0], true),
            'table' => $spec->table(),
            'section' => $spec->sectionKey(),
            'snake' => Str::snake($spec->entity),
            'arrangements' => $arrangements === [] ? '' : PHP_EOL.implode(PHP_EOL, $arrangements).PHP_EOL,
            'storePayload' => implode(PHP_EOL, $storePayload),
            'updatePayload' => implode(PHP_EOL, $updatePayload),
            'storeMarker' => implode(PHP_EOL, [$storeMarker ?? "            'is_active' => 1,", ...$storedValues]),
            'updateMarker' => $updateMarker ?? '',
            'validationTest' => $requiredKeys === [] ? '' : $this->stub('admin-test-validation', [
                'section' => $spec->sectionKey(),
                'table' => $spec->table(),
                'requiredKeys' => implode(', ', $requiredKeys),
            ]),
        ]);
    }

    /**
     * @param  list<ModuleField>  $fields
     * @param  list<string>  $problems
     */
    private function insertIntoDump(string $dump, ModuleSpec $spec, array $fields, string $migrationName, array &$problems): string
    {
        $table = $spec->table();
        $definitions = ['  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT'];
        $keys = [];
        $constraints = [];

        foreach ($fields as $field) {
            $definitions[] = '  '.$field->sqlColumn();
            $foreignKey = $field->sqlForeignKeyName($table);

            if ($foreignKey !== null) {
                $keys[] = "  KEY `$foreignKey` (`{$field->column()}`)";
                $constraints[] = '  '.$field->sqlConstraint($table);
            }
        }

        $definitions = [
            ...$definitions,
            "  `is_active` tinyint(1) NOT NULL DEFAULT '1'",
            '  `created_at` timestamp NULL DEFAULT NULL',
            '  `updated_at` timestamp NULL DEFAULT NULL',
            '  PRIMARY KEY (`id`)',
            ...$keys,
            ...$constraints,
        ];

        $block = $this->stub('install-table', ['table' => $table, 'definitions' => implode(','.PHP_EOL, $definitions)]);
        $lines = explode("\n", $dump);
        $anchor = null;
        $closing = null;

        foreach ($lines as $index => $line) {
            if ($anchor === null && preg_match('/^-- Table structure for table `([^`]+)`$/', $line, $match) && strcmp($match[1], $table) > 0) {
                $anchor = $index - 1;
            }

            if ($line === '/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;') {
                $closing = $index;
            }
        }

        if ($anchor === null && $closing === null) {
            $problems[] = 'No anchor for the new table in '.self::INSTALL_DUMP.'.';

            return $dump;
        }

        $blockLines = explode("\n", rtrim($block, "\n"));
        array_splice($lines, $anchor ?? $closing, 0, $anchor !== null ? [...$blockLines, ''] : ['', ...$blockLines]);

        foreach ($lines as $index => $line) {
            if (str_starts_with($line, 'INSERT INTO `migrations` VALUES ') && str_ends_with($line, ');')) {
                preg_match_all('/\((\d+),\'[^\']*\',(\d+)\)/', $line, $rows);
                $id = max(array_map(intval(...), $rows[1])) + 1;
                $batch = max(array_map(intval(...), $rows[2])) + 1;
                $lines[$index] = substr($line, 0, -1).",($id,'$migrationName',$batch);";

                return implode("\n", $lines);
            }
        }

        $problems[] = 'No INSERT INTO `migrations` row in '.self::INSTALL_DUMP.' to register the migration in.';

        return $dump;
    }

    /**
     * Inserts the section after the last one that declares the same dashboard group, or at the end of the array.
     *
     * @param  list<ModuleField>  $fields
     * @param  list<string>  $problems
     */
    private function insertSection(string $config, ModuleSpec $spec, array $fields, array &$problems): string
    {
        $lines = explode("\n", $config);
        $open = array_search("    'section' => [", $lines, true);

        if ($open === false) {
            $problems[] = 'No \'section\' array in '.self::SECTION_CONFIG.'.';

            return $config;
        }

        if ($this->declaresKey(self::SECTION_CONFIG, 'section', $spec->sectionKey())) {
            $problems[] = "The Admin Section [{$spec->sectionKey()}] already exists in ".self::SECTION_CONFIG.'.';

            return $config;
        }

        if (! $this->declaresKey(self::SECTION_CONFIG, 'groups', $spec->section)) {
            $problems[] = "Declare the Dashboard Group [$spec->section] under 'groups' in ".self::SECTION_CONFIG.'.';

            return $config;
        }

        $close = null;
        $insertAt = null;
        $group = null;

        for ($index = $open + 1; $index < count($lines); $index++) {
            $line = $lines[$index];

            if ($line === '    ],') {
                $close = $index;

                break;
            }

            if (preg_match('/^        \'([^\']+)\' => \[$/', $line)) {
                $group = null;
            } elseif (preg_match("/^            'section' => '([^']*)',$/", $line, $match)) {
                $group = $match[1];
            } elseif ($line === '        ],' && $group === $spec->section) {
                $insertAt = $index + 1;
            }
        }

        if ($close === null) {
            $problems[] = 'The \'section\' array of '.self::SECTION_CONFIG.' has no closing line.';

            return $config;
        }

        $searchable = array_values(array_filter($fields, fn (ModuleField $field): bool => $field->isSearchableText()));
        $relations = array_values(array_filter($fields, fn (ModuleField $field): bool => $field->type === ModuleFieldType::BelongsTo));

        $section = $this->stub('section', [
            'section' => $spec->sectionKey(),
            'entity' => $spec->entity,
            'title' => var_export($spec->labels['it'], true),
            'group' => $spec->section,
            'roles' => '['.implode(', ', array_map(fn (string $role): string => var_export($role, true), $spec->roles)).']',
            'listColumns' => implode('', array_map(
                fn (string $column): string => '                '.$column.PHP_EOL,
                array_values(array_filter(array_map(fn (ModuleField $field): ?string => $field->listColumn(), $fields))),
            )),
            'searchFields' => $searchable === [] ? '' : "                '{$searchable[0]->name}' => ['type' => 'text', 'label' => '{$searchable[0]->name}', 'field' => '{$searchable[0]->name}'],".PHP_EOL,
            'withRelation' => $relations === [] ? '' : PHP_EOL."            'withRelation' => [".implode(', ', array_map(fn (ModuleField $field): string => "'$field->name'", $relations)).'],',
            'orderBy' => $spec->orderBy,
            'orderType' => $spec->orderDirection,
        ]);

        array_splice($lines, $insertAt ?? $close, 0, explode("\n", rtrim($section, "\n")));

        return implode("\n", $lines);
    }

    /**
     * Inserts the label into the alphabetical body of the array, leaving the order of the other keys alone:
     * between the body keys that bracket it, before the first key there that sorts after it.
     *
     * @param  list<string>  $problems
     */
    private function insertLabel(string $content, string $path, string $array, string $key, string $label, array &$problems): string
    {
        $lines = explode("\n", $content);
        $open = array_search("    '$array' => [", $lines, true);

        if ($open === false) {
            $problems[] = "No '$array' array in $path.";

            return $content;
        }

        $close = null;
        $keys = [];

        for ($index = $open + 1; $index < count($lines); $index++) {
            if ($lines[$index] === '    ],') {
                $close = $index;

                break;
            }

            if (preg_match("/^        '([^']+)' => /", $lines[$index], $match)) {
                $keys[$index] = $match[1];
            }
        }

        if ($close === null) {
            $problems[] = "The '$array' array of $path has no closing line.";

            return $content;
        }

        $body = $this->alphabeticalBody($keys);
        $before = array_filter($body, fn (string $existing): bool => strcmp($existing, $key) < 0);
        $after = array_filter($body, fn (string $existing): bool => strcmp($existing, $key) > 0);
        $gapStart = $before === [] ? $open + 1 : (int) array_key_last($before) + 1;
        $insertAt = $after === [] ? $close : (int) array_key_first($after);

        foreach ($keys as $line => $existing) {
            if ($line >= $gapStart && $line < $insertAt && strcmp($existing, $key) > 0) {
                $insertAt = $line;
            }
        }

        array_splice($lines, $insertAt, 0, ["        '$key' => ".var_export($label, true).',']);

        return implode("\n", $lines);
    }

    /**
     * The longest increasing subsequence of the keys, in file order: the keys already in alphabetical
     * order relative to each other, skipping the out-of-place ones wherever they sit (start, middle or end).
     *
     * @param  array<int, string>  $keys  line index => key
     * @return array<int, string>
     */
    private function alphabeticalBody(array $keys): array
    {
        $lineIndexes = array_keys($keys);
        $length = [];
        $previous = [];

        foreach ($lineIndexes as $position => $line) {
            $length[$position] = 1;
            $previous[$position] = null;

            for ($earlier = 0; $earlier < $position; $earlier++) {
                if (strcmp($keys[$lineIndexes[$earlier]], $keys[$line]) < 0 && $length[$position] < $length[$earlier] + 1) {
                    $length[$position] = $length[$earlier] + 1;
                    $previous[$position] = $earlier;
                }
            }
        }

        $body = [];

        for ($position = $length === [] ? null : array_search(max($length), $length, true); $position !== null; $position = $previous[$position]) {
            $body[$lineIndexes[$position]] = $keys[$lineIndexes[$position]];
        }

        ksort($body);

        return $body;
    }

    /**
     * @param  list<string>  $problems
     */
    private function insertCoverImageReference(string $content, string $table, array &$problems): string
    {
        $lines = explode("\n", $content);
        $open = array_search('    public const array COVER_IMAGE_REFERENCES = [', $lines, true);
        $close = $open === false ? false : array_search('    ];', array_slice($lines, $open, preserve_keys: true), true);

        if ($close === false) {
            $problems[] = 'No COVER_IMAGE_REFERENCES array in '.self::MEDIA_MODEL.' to declare the Cover Image in.';

            return $content;
        }

        array_splice($lines, (int) $close, 0, ["        '$table' => 'image_media_id',"]);

        return implode("\n", $lines);
    }

    /**
     * Reads the key from the array the file returns when PHP loads it, so a key written in any quoting style counts.
     */
    private function declaresKey(string $relativePath, string $array, string $key): bool
    {
        $declared = require $this->path($relativePath);

        return is_array($declared[$array] ?? null) && array_key_exists($key, $declared[$array]);
    }

    /**
     * @param  list<string>  $classes
     */
    private function imports(array $classes, string $namespace): string
    {
        $classes = array_unique(array_filter(
            $classes,
            fn (string $class): bool => Str::beforeLast($class, '\\') !== $namespace,
        ));
        sort($classes, SORT_STRING | SORT_FLAG_CASE);

        return implode(PHP_EOL, array_map(fn (string $class): string => "use $class;", $classes));
    }

    /**
     * @param  array<string, string>  $replacements
     */
    private function stub(string $name, array $replacements): string
    {
        $replacements = array_combine(
            array_map(fn (string $key): string => '{{ '.$key.' }}', array_keys($replacements)),
            $replacements,
        );

        return strtr($this->read(self::STUBS.'/'.$name.'.stub'), $replacements);
    }

    private function read(string $relativePath): string
    {
        return (string) file_get_contents($this->path($relativePath));
    }

    private function path(string $relativePath): string
    {
        return $this->basePath.'/'.$relativePath;
    }
}
