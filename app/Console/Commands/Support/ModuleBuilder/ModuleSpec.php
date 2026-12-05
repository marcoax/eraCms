<?php

namespace App\Console\Commands\Support\ModuleBuilder;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Domain\Media\Mediable;
use App\eraCms\Tools\AdminUrl;
use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use ReflectionClass;
use ReflectionMethod;

/**
 * The validated module spec read by `eracms:make-module` (version 1).
 */
final readonly class ModuleSpec
{
    private const array KEYS = ['version', 'entity', 'fields', 'roles', 'labels', 'section', 'builder', 'order_by'];

    private const array FIELD_KEYS = ['name', 'type', 'nullable', 'required', 'label'];

    private const array GENERATED_COLUMNS = ['id', 'is_active', 'created_at', 'updated_at'];

    /**
     * What the generated model extends, uses and implements: a relation method must not redeclare their methods.
     * A spec with a Cover Image also adds `Mediable`, see MEDIABLE_CONTRACT.
     *
     * @see ModuleGenerator::model()
     */
    private const array MODEL_CONTRACTS = [Model::class, HasFactory::class, HasFieldSpec::class];

    /**
     * The trait the generated model uses when the spec has a Cover Image: its methods (`imageMedia()`, `gallery()`, the private `imageMediaFileName()`...) are reserved too.
     */
    private const string MEDIABLE_CONTRACT = Mediable::class;

    /**
     * @param  list<ModuleField>  $fields
     * @param  list<string>  $roles
     * @param  array{it: string, en: string}  $labels
     * @param  list<string>  $defaulted  the optional keys the spec left out
     * @param  bool  $filtersByPublicationDate  a publicationDate field: the builder is generated and `published()` filters by it
     */
    public function __construct(
        public string $entity,
        public array $fields,
        public array $roles,
        public array $labels,
        public string $section,
        public bool $builder,
        public string $orderBy,
        public string $orderDirection,
        public array $defaulted,
        public bool $filtersByPublicationDate = false,
    ) {}

    /**
     * @param  array<mixed>  $data
     *
     * @throws ModuleSpecException listing every problem found
     */
    public static function fromArray(array $data): self
    {
        $validator = Validator::make($data, [
            'version' => ['required', 'integer', Rule::in([1])],
            'entity' => ['required', 'string', 'regex:/^[A-Z][A-Za-z0-9]*$/'],
            'fields' => ['required', 'list'],
            'fields.*' => ['array'],
            'fields.*.name' => ['required', 'string', 'regex:/^[a-z][a-z0-9_]*$/', 'distinct'],
            'fields.*.type' => ['required', 'string', Rule::enum(ModuleFieldType::class)],
            'fields.*.nullable' => ['filled', 'boolean'],
            'fields.*.required' => ['filled', 'boolean'],
            'fields.*.precision' => ['required_if:fields.*.type,decimal', 'integer', 'between:1,65'],
            'fields.*.scale' => ['required_if:fields.*.type,decimal', 'integer', 'between:0,30', 'lte:fields.*.precision'],
            'fields.*.model' => ['required_if:fields.*.type,belongsTo', 'string', 'regex:/^[A-Z][A-Za-z0-9]*$/'],
            'fields.*.domain' => ['filled', 'string'],
            'fields.*.label' => ['array:it,en'],
            'fields.*.label.it' => ['filled', 'string'],
            'fields.*.label.en' => ['filled', 'string'],
            'roles' => ['required', 'list'],
            'roles.*' => ['required', 'string', 'distinct'],
            'labels' => ['required', 'array'],
            'labels.it' => ['required', 'string'],
            'labels.en' => ['required', 'string'],
            'section' => ['filled', 'string', 'regex:/^[a-z][a-z0-9_]*$/'],
            'builder' => ['filled', 'boolean'],
            'order_by' => ['array'],
            'order_by.field' => ['required_with:order_by', 'string'],
            'order_by.direction' => ['filled', Rule::in(['asc', 'desc', 'ASC', 'DESC'])],
        ]);

        $problems = $validator->errors()->all();
        array_push($problems, ...self::semanticProblems($data));

        if ($problems !== []) {
            throw new ModuleSpecException(array_values(array_unique($problems)));
        }

        $fields = array_map(self::field(...), $data['fields']);
        usort($fields, fn (ModuleField $first, ModuleField $second): int => $second->isCategory() <=> $first->isCategory());
        $filtersByPublicationDate = in_array(ModuleFieldType::PublicationDate, array_column($fields, 'type'), true);

        return new self(
            entity: $data['entity'],
            fields: $fields,
            roles: $data['roles'],
            labels: ['it' => $data['labels']['it'], 'en' => $data['labels']['en']],
            section: $data['section'] ?? 'cms',
            builder: $filtersByPublicationDate || (bool) ($data['builder'] ?? false),
            orderBy: $data['order_by']['field'] ?? 'id',
            orderDirection: strtoupper($data['order_by']['direction'] ?? 'DESC'),
            defaulted: array_values(array_filter(
                ['section', 'builder', 'order_by'],
                fn (string $key): bool => ! array_key_exists($key, $data) && ! ($key === 'builder' && $filtersByPublicationDate),
            )),
            filtersByPublicationDate: $filtersByPublicationDate,
        );
    }

    public function table(): string
    {
        return Str::snake(Str::pluralStudly($this->entity));
    }

    /**
     * The Admin Section key, which is also the admin.models label key: the one the admin derives from the model name.
     *
     * @see AdminUrl::to()
     * @see AdminSectionConfig::label()
     */
    public function sectionKey(): string
    {
        return strtolower(Str::plural($this->entity));
    }

    /**
     * @param  array<mixed>  $data
     * @return list<string>
     */
    private static function semanticProblems(array $data): array
    {
        $problems = [];

        foreach (array_diff(array_keys($data), self::KEYS) as $key) {
            $problems[] = "Unknown key [$key]: version 1 reads only ".implode(', ', self::KEYS).'.';
        }

        foreach (self::strings($data) as $path => $value) {
            if (preg_match('/\p{Cc}/u', $value)) {
                $problems[] = "$path: remove the control characters (newlines, tabs); the generated PHP files hold every spec string on one line.";
            }
        }

        foreach (self::strings($data) as $path => $value) {
            if (! preg_match('/^(labels|fields\.\d+\.label)\.(it|en)$/', $path)) {
                continue;
            }

            if (str_contains($value, '{{') || str_contains($value, '}}')) {
                $problems[] = "$path: remove the {{ and }} delimiters; the admin renders the label inside a Vue template, which would evaluate them.";
            }

            if (str_contains($value, '<') || str_contains($value, '>')) {
                $problems[] = "$path: remove the < and > characters; the admin renders the label as raw HTML.";
            }
        }

        if (array_key_exists('roles', $data) && $data['roles'] === []) {
            $problems[] = 'The roles list is empty: name at least one role.';
        }

        $fields = is_array($data['fields'] ?? null) ? $data['fields'] : [];
        $columns = self::GENERATED_COLUMNS;
        $declaredBy = [];
        $hasCoverImage = in_array(ModuleFieldType::Image->value, array_map(fn (mixed $field): mixed => is_array($field) ? $field['type'] ?? null : null, $fields), true);

        foreach ($fields as $index => $field) {
            if (! is_array($field)) {
                continue;
            }

            $name = is_string($field['name'] ?? null) ? $field['name'] : '';
            $type = is_string($field['type'] ?? null) ? ModuleFieldType::tryFrom($field['type']) : null;

            if ($name === 'is_active') {
                $problems[] = "fields.$index: is_active is always generated; remove it from the spec.";
            } elseif (in_array($name, self::GENERATED_COLUMNS, true)) {
                $problems[] = "fields.$index: $name is always generated; remove it from the spec.";
            }

            if ($type === null) {
                continue;
            }

            foreach (array_diff(array_keys($field), [...self::FIELD_KEYS, ...$type->options()]) as $key) {
                $problems[] = "fields.$index: unknown key [$key] for a {$type->value} field.";
            }

            if ($type === ModuleFieldType::BelongsTo) {
                $problems = [...$problems, ...self::relationProblems($index, $name, $field['model'] ?? null, $hasCoverImage)];

                if (array_key_exists('domain', $field) && ($field['model'] ?? null) !== 'Domain') {
                    $model = is_string($field['model'] ?? null) ? $field['model'] : '';
                    $problems[] = "fields.$index: the domain option filters a relation to Domain; remove it from the $model relation.";
                }
            }

            if ($type->fixedName() !== null && $name !== $type->fixedName()) {
                $problems[] = "fields.$index: name the {$type->value} field [{$type->fixedName()}].";
            }

            if ($type->fixedName() !== null && in_array($field['nullable'] ?? null, [false, 0, '0'], true)) {
                $problems[] = "fields.$index: a {$type->value} column is always nullable; use required for the form.";
            }

            $column = match ($type) {
                ModuleFieldType::BelongsTo => $name.'_id',
                ModuleFieldType::Image => $name.'_media_id',
                default => $name,
            };

            if (isset($declaredBy[$column]) && ($fields[$declaredBy[$column]]['name'] ?? null) !== $name) {
                $problems[] = "fields.$index: the column [$column] is already declared by fields.{$declaredBy[$column]}.";
            }

            $declaredBy[$column] ??= $index;
            $columns[] = $column;
        }

        $orderBy = $data['order_by']['field'] ?? null;

        if (is_string($orderBy) && ! in_array($orderBy, $columns, true)) {
            $problems[] = "order_by.field [$orderBy] is not a column of the module: use one of ".implode(', ', $columns).'.';
        }

        return $problems;
    }

    /**
     * @return list<string>
     */
    private static function relationProblems(int|string $index, string $name, mixed $model, bool $hasCoverImage): array
    {
        $problems = [];

        if (str_ends_with($name, '_id')) {
            $problems[] = "fields.$index: name the relation [".substr($name, 0, -3)."], not [$name]; the column gets the _id suffix.";
        }

        $overridden = self::modelMethods($hasCoverImage)[strtolower($name)] ?? null;

        if ($overridden !== null) {
            $problems[] = "fields.$index: the relation [$name] would override $overridden() of the generated model; choose another name.";
        }

        if (! is_string($model) || $model === '') {
            return $problems;
        }

        $class = 'App\\Models\\'.$model;

        if (! class_exists($class) || ! is_subclass_of($class, Model::class)) {
            $problems[] = "fields.$index: model [$model] is not a model in App\\Models.";
        } elseif (! in_array(HasFactory::class, class_uses_recursive($class), true)) {
            $problems[] = "fields.$index: model [$model] has no factory, which the generated admin test needs.";
        }

        return $problems;
    }

    /**
     * Every string of the spec, keyed by its dotted path.
     *
     * @param  array<mixed>  $data
     * @return array<string, string>
     */
    private static function strings(array $data, string $prefix = ''): array
    {
        $strings = [];

        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $strings[$prefix.$key] = $value;
            } elseif (is_array($value)) {
                $strings = [...$strings, ...self::strings($value, $prefix.$key.'.')];
            }
        }

        return $strings;
    }

    /**
     * The methods a relation would override, keyed by lowercase name: PHP matches method names case-insensitively.
     * A trait's private methods count too, since they are copied into the generated model; a parent class's do not.
     *
     * @param  bool  $hasCoverImage  the model also uses `Mediable`
     * @return array<string, string>
     */
    private static function modelMethods(bool $hasCoverImage): array
    {
        $methods = [];

        foreach ($hasCoverImage ? [...self::MODEL_CONTRACTS, self::MEDIABLE_CONTRACT] : self::MODEL_CONTRACTS as $class) {
            $reflection = new ReflectionClass($class);
            $visibility = ReflectionMethod::IS_PUBLIC | ReflectionMethod::IS_PROTECTED | ($reflection->isTrait() ? ReflectionMethod::IS_PRIVATE : 0);

            foreach ($reflection->getMethods($visibility) as $method) {
                $methods[strtolower($method->getName())] = $method->getName();
            }
        }

        return $methods;
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private static function field(array $field): ModuleField
    {
        $type = ModuleFieldType::from($field['type']);
        $required = (bool) ($field['required'] ?? false);
        $model = $type === ModuleFieldType::BelongsTo ? 'App\\Models\\'.$field['model'] : null;

        return new ModuleField(
            name: $field['name'],
            type: $type,
            nullable: $type->fixedName() !== null || (bool) ($field['nullable'] ?? ! $required),
            required: $required,
            precision: (int) ($field['precision'] ?? 8),
            scale: (int) ($field['scale'] ?? 2),
            model: $model,
            domain: $field['domain'] ?? null,
            referencedTable: match (true) {
                $model !== null => new $model()->getTable(),
                $type === ModuleFieldType::Image => new Media()->getTable(),
                default => null,
            },
            labels: $field['label'] ?? [],
        );
    }
}
