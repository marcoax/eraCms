<?php

namespace App\Console\Commands\Support\ModuleBuilder;

use App\eraCms\Domain\Media\Mediable;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\DateObject;
use App\eraCms\Tools\ValueObject\Form\DatePickerObject;
use App\eraCms\Tools\ValueObject\Form\EmailObject;
use App\eraCms\Tools\ValueObject\Form\FileManagerObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\MediaDocUploadObject;
use App\eraCms\Tools\ValueObject\Form\NumberObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use App\eraCms\Tools\ValueObject\Form\TextAreaObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use App\Models\Category;
use App\Models\Media;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * One field of a module spec, and everything the generated files say about it.
 */
final readonly class ModuleField
{
    /**
     * The admin form format of a datetime: the picker shows the time control only when the format has hours.
     *
     * @see DateObject::pickerConfig()
     */
    private const string DATETIME_FORMAT = 'd-m-Y H:i';

    /**
     * @param  class-string|null  $model  the related model of a belongsTo
     * @param  string|null  $referencedTable  the table the column references: the related model's, or `media` for the Cover Image
     * @param  bool  $referencesBigKey  the related table's id is a bigint: `foreignId()` fits, otherwise the column mirrors an `increments()` key
     * @param  array<string, string>  $labels  the `admin.label.<name>` text per locale the spec gives
     */
    public function __construct(
        public string $name,
        public ModuleFieldType $type,
        public bool $nullable,
        public bool $required,
        public int $precision = 8,
        public int $scale = 2,
        public ?string $model = null,
        public ?string $domain = null,
        public ?string $referencedTable = null,
        public bool $referencesBigKey = true,
        public array $labels = [],
    ) {}

    public function withReferencedKey(bool $referencesBigKey): self
    {
        return new self(
            $this->name, $this->type, $this->nullable, $this->required, $this->precision, $this->scale,
            $this->model, $this->domain, $this->referencedTable, $referencesBigKey, $this->labels,
        );
    }

    public function column(): string
    {
        return match ($this->type) {
            ModuleFieldType::BelongsTo => $this->name.'_id',
            ModuleFieldType::Image => $this->name.'_media_id',
            default => $this->name,
        };
    }

    /**
     * A category relation: a belongsTo to `Category`, declared with `RelationObject::category()` and placed first.
     */
    public function isCategory(): bool
    {
        return $this->type === ModuleFieldType::BelongsTo && $this->model === Category::class;
    }

    /**
     * The model a factory or a test creates for this field: the related model, or the Media of the Cover Image.
     *
     * @return class-string|null
     */
    public function relatedModel(): ?string
    {
        return $this->type === ModuleFieldType::Image ? Media::class : $this->model;
    }

    /**
     * Whether the factory creates the related record: an optional relation stays empty.
     */
    public function createsRelatedRecord(): bool
    {
        return $this->relatedModel() !== null && ($this->required || ! $this->nullable);
    }

    /**
     * The `admin.label.<name>` text written when the key is missing: the spec's, or the name as words.
     */
    public function label(string $locale): string
    {
        return $this->labels[$locale] ?? Str::ucfirst(str_replace('_', ' ', $this->name));
    }

    /**
     * Whether an empty form fails on this field.
     */
    public function rejectsEmptyForm(): bool
    {
        return $this->required;
    }

    /**
     * @return list<string>
     */
    public function migrationLines(): array
    {
        $column = $this->column();
        $nullable = $this->nullable ? '->nullable()' : '';

        return match ($this->type) {
            ModuleFieldType::String, ModuleFieldType::Email, ModuleFieldType::Document => ["\$table->string('$column', 255)$nullable;"],
            ModuleFieldType::Text, ModuleFieldType::Html => ["\$table->text('$column')$nullable;"],
            ModuleFieldType::Integer => ["\$table->integer('$column')$nullable;"],
            ModuleFieldType::Decimal => ["\$table->decimal('$column', $this->precision, $this->scale)$nullable;"],
            ModuleFieldType::Boolean => ["\$table->boolean('$column')$nullable;"],
            ModuleFieldType::Date, ModuleFieldType::PublicationDate => ["\$table->date('$column')$nullable;"],
            ModuleFieldType::Datetime => ["\$table->dateTime('$column')$nullable;"],
            ModuleFieldType::BelongsTo, ModuleFieldType::Image => $this->referencesBigKey
                ? ["\$table->foreignId('$column'){$nullable}->constrained('$this->referencedTable'){$this->onDelete()};"]
                : [
                    "\$table->unsignedInteger('$column')$nullable;",
                    "\$table->foreign('$column')->references('id')->on('$this->referencedTable'){$this->onDelete()};",
                ],
        };
    }

    /**
     * Deleting the media clears the Cover Image instead of failing, as on News.
     */
    private function onDelete(): string
    {
        return $this->type === ModuleFieldType::Image ? '->nullOnDelete()' : '';
    }

    public function sqlColumn(): string
    {
        $collated = ' COLLATE utf8mb4_unicode_ci';

        $definition = match ($this->type) {
            ModuleFieldType::String, ModuleFieldType::Email, ModuleFieldType::Document => 'varchar(255)'.$collated,
            ModuleFieldType::Text, ModuleFieldType::Html => 'text'.$collated,
            ModuleFieldType::Integer => 'int(11)',
            ModuleFieldType::Decimal => "decimal($this->precision,$this->scale)",
            ModuleFieldType::Boolean => 'tinyint(1)',
            ModuleFieldType::Date, ModuleFieldType::PublicationDate => 'date',
            ModuleFieldType::Datetime => 'datetime',
            ModuleFieldType::BelongsTo, ModuleFieldType::Image => $this->referencesBigKey ? 'bigint(20) unsigned' : 'int(10) unsigned',
        };

        $isText = in_array($this->type, [ModuleFieldType::Text, ModuleFieldType::Html], true);
        $nullability = match (true) {
            ! $this->nullable => ' NOT NULL',
            $isText => '',
            default => ' DEFAULT NULL',
        };

        return '`'.$this->column().'` '.$definition.$nullability;
    }

    public function sqlForeignKeyName(string $table): ?string
    {
        return $this->referencedTable !== null ? $table.'_'.$this->column().'_foreign' : null;
    }

    /**
     * The install dump foreign key constraint, or null; a Cover Image is cleared when its media is deleted.
     */
    public function sqlConstraint(string $table): ?string
    {
        $name = $this->sqlForeignKeyName($table);

        return $name === null ? null : "CONSTRAINT `$name` FOREIGN KEY (`{$this->column()}`) REFERENCES `$this->referencedTable` (`id`)"
            .($this->type === ModuleFieldType::Image ? ' ON DELETE SET NULL' : '');
    }

    /**
     * @return list<class-string>
     */
    public function formImports(): array
    {
        return [match ($this->type) {
            ModuleFieldType::String => InputObject::class,
            ModuleFieldType::Text => TextAreaObject::class,
            ModuleFieldType::Html => WysiwygObject::class,
            ModuleFieldType::Integer, ModuleFieldType::Decimal => NumberObject::class,
            ModuleFieldType::Boolean => CheckBoxObject::class,
            ModuleFieldType::Date, ModuleFieldType::Datetime, ModuleFieldType::PublicationDate => DatePickerObject::class,
            ModuleFieldType::Email => EmailObject::class,
            ModuleFieldType::Image => FileManagerObject::class,
            ModuleFieldType::Document => MediaDocUploadObject::class,
            ModuleFieldType::BelongsTo => RelationObject::class,
        }];
    }

    public function formExpression(string $mediaFolder): string
    {
        $required = $this->required ? 'required: true' : '';

        return match ($this->type) {
            ModuleFieldType::Datetime => 'new DatePickerObject('.($required === '' ? '' : $required.', ')."format: '".self::DATETIME_FORMAT."', validation: ['".($this->required ? 'required' : 'nullable')."', 'date_format:".self::DATETIME_FORMAT."'])",
            ModuleFieldType::String, ModuleFieldType::Text, ModuleFieldType::Html, ModuleFieldType::Boolean, ModuleFieldType::Date, ModuleFieldType::PublicationDate => $required === ''
                ? 'new '.$this->type->formObject()
                : 'new '.$this->type->formObject()."($required)",
            ModuleFieldType::Integer, ModuleFieldType::Decimal => 'new NumberObject('.($required === '' ? '' : $required.', ')."validation: ['".implode("', '", $this->numberValidation())."'])",
            ModuleFieldType::Email => $this->required
                ? "new EmailObject(validation: ['required', 'email'])"
                : "new EmailObject(required: false, validation: ['nullable', 'email'])",
            ModuleFieldType::Image => 'new FileManagerObject('.($required === '' ? '' : $required.', ')."collection: 'images')",
            ModuleFieldType::Document => 'new MediaDocUploadObject('.($required === '' ? '' : $required.', ')."folder: '$mediaFolder')",
            ModuleFieldType::BelongsTo => match (true) {
                $this->domain !== null => "RelationObject::domain(['filter' => ['domain' => ".var_export($this->domain, true)."], 'required' => ".var_export($this->required, true).'])',
                $this->isCategory() => 'RelationObject::category('.($this->required ? "['required' => true]" : '').')',
                default => 'new RelationObject(model: '.class_basename((string) $this->model).'::class'.($this->required ? ', required: true' : '').')',
            },
        };
    }

    /**
     * The `getFieldSpec()` line: a field whose column differs from its name passes the name, the key of its label.
     */
    public function formLine(string $mediaFolder): string
    {
        $label = $this->column() === $this->name ? '' : ", '$this->name'";

        return "->add('{$this->column()}', {$this->formExpression($mediaFolder)}$label)";
    }

    /**
     * The form object the plan shows: the named constructor when the field uses one.
     */
    public function planFormObject(): string
    {
        return match (true) {
            $this->domain !== null => 'RelationObject::domain()',
            $this->isCategory() => 'RelationObject::category()',
            $this->type === ModuleFieldType::Image => 'FileManagerObject (Cover Image)',
            default => $this->type->formObject(),
        };
    }

    /**
     * The admin rules of a number field: a whole number for an integer, a value the DECIMAL(precision, scale) column stores as entered for a decimal.
     *
     * @return list<string>
     */
    public function numberValidation(): array
    {
        $presence = $this->required ? 'required' : 'nullable';

        if ($this->type === ModuleFieldType::Integer) {
            return [$presence, 'integer'];
        }

        $integerDigits = $this->precision - $this->scale;
        $largest = ($integerDigits > 0 ? str_repeat('9', $integerDigits) : '0').($this->scale > 0 ? '.'.str_repeat('9', $this->scale) : '');

        return [$presence, 'decimal:0,'.$this->scale, "between:-$largest,$largest"];
    }

    /**
     * The largest value the DECIMAL(precision, scale) column stores, e.g. 0.99 for (2, 2).
     */
    private function largestDecimal(): float
    {
        return round(10 ** ($this->precision - $this->scale) - 10 ** -$this->scale, $this->scale);
    }

    /**
     * A posted decimal that fits the column: 12.50 when two integer digits are available, smaller otherwise.
     */
    private function decimalSample(bool $updated): string
    {
        $integerDigits = $this->precision - $this->scale;
        $value = match (true) {
            $integerDigits >= 2 => $updated ? 13.5 : 12.5,
            $integerDigits === 1 => $updated ? 2.5 : 1.5,
            default => $updated ? 0.75 : 0.5,
        };

        return number_format($value, $this->scale, '.', '');
    }

    public function cast(): ?string
    {
        return match ($this->type) {
            ModuleFieldType::Integer => 'integer',
            ModuleFieldType::Decimal => 'decimal:'.$this->scale,
            ModuleFieldType::Boolean => 'boolean',
            ModuleFieldType::Date, ModuleFieldType::PublicationDate => 'date',
            ModuleFieldType::Datetime => 'datetime',
            default => null,
        };
    }

    public function docProperty(): ?string
    {
        return in_array($this->type, [ModuleFieldType::Date, ModuleFieldType::Datetime, ModuleFieldType::PublicationDate], true)
            ? '@property Carbon|null $'.$this->name
            : null;
    }

    /**
     * @return list<class-string>
     */
    public function modelImports(): array
    {
        return match ($this->type) {
            ModuleFieldType::Date, ModuleFieldType::Datetime, ModuleFieldType::PublicationDate => [Carbon::class],
            ModuleFieldType::BelongsTo => [BelongsTo::class, (string) $this->model],
            ModuleFieldType::Image => [Mediable::class],
            default => [],
        };
    }

    /**
     * The trait the model uses for this field: `Mediable` gives the Cover Image its `imageMedia` relation.
     */
    public function modelTrait(): ?string
    {
        return $this->type === ModuleFieldType::Image ? 'Mediable' : null;
    }

    public function relationMethod(): ?string
    {
        if ($this->type !== ModuleFieldType::BelongsTo) {
            return null;
        }

        $related = class_basename((string) $this->model);

        return implode(PHP_EOL, [
            '    /**',
            "     * @return BelongsTo<$related, \$this>",
            '     */',
            "    public function $this->name(): BelongsTo",
            '    {',
            "        return \$this->belongsTo($related::class, '{$this->column()}');",
            '    }',
        ]);
    }

    /**
     * The column of the admin list, as a list.php entry, or null when the type is not listed.
     */
    public function listColumn(): ?string
    {
        $name = $this->name;

        return match ($this->type) {
            ModuleFieldType::String, ModuleFieldType::Email, ModuleFieldType::Decimal => "'$name' => ['type' => 'text', 'field' => '$name', 'orderable' => true],",
            ModuleFieldType::Integer => "'$name' => ['type' => 'integer', 'field' => '$name', 'orderable' => true],",
            ModuleFieldType::Boolean => "'$name' => ['type' => 'boolean', 'field' => '$name', 'orderable' => true],",
            ModuleFieldType::Date, ModuleFieldType::PublicationDate => "'$name' => ['type' => 'date', 'field' => '$name', 'orderable' => true],",
            ModuleFieldType::Datetime => "'$name' => ['type' => 'date', 'field' => '$name', 'format' => '".self::DATETIME_FORMAT."', 'orderable' => true],",
            ModuleFieldType::Image => "'$name' => ['type' => 'relation_image', 'relation' => 'imageMedia', 'field' => 'file_name'],",
            ModuleFieldType::BelongsTo => "'$name' => ['type' => 'relation', 'relation' => '$name', 'field' => 'title'],",
            ModuleFieldType::Text, ModuleFieldType::Html, ModuleFieldType::Document => null,
        };
    }

    public function isSearchableText(): bool
    {
        return in_array($this->type, [ModuleFieldType::String, ModuleFieldType::Email], true);
    }

    public function factoryValue(): string
    {
        return match ($this->type) {
            ModuleFieldType::String => '$this->faker->sentence(3)',
            ModuleFieldType::Text => '$this->faker->paragraph()',
            ModuleFieldType::Html => "'<p>'.\$this->faker->paragraph().'</p>'",
            ModuleFieldType::Integer => '$this->faker->numberBetween(1, 100)',
            ModuleFieldType::Decimal => "\$this->faker->randomFloat($this->scale, 0, ".min(999, $this->largestDecimal()).')',
            ModuleFieldType::Boolean => '$this->faker->boolean()',
            ModuleFieldType::Date, ModuleFieldType::PublicationDate => "\$this->faker->date('Y-m-d')",
            ModuleFieldType::Datetime => "\$this->faker->dateTime()->format('Y-m-d H:i:s')",
            ModuleFieldType::Email => '$this->faker->safeEmail()',
            ModuleFieldType::Document => $this->nullable ? 'null' : "\$this->faker->word().'.pdf'",
            ModuleFieldType::BelongsTo, ModuleFieldType::Image => match (true) {
                ! $this->createsRelatedRecord() => 'null',
                $this->type === ModuleFieldType::Image => 'Media::factory()->library()',
                default => class_basename((string) $this->model).'::factory()',
            },
        };
    }

    /**
     * The value the generated admin test posts, or null when the form is posted without it.
     */
    public function payloadValue(bool $updated): ?string
    {
        $variant = $updated ? 'Updated' : 'Sample';

        return match ($this->type) {
            ModuleFieldType::String => var_export("$variant $this->name", true),
            ModuleFieldType::Text => var_export("$variant text", true),
            ModuleFieldType::Html => var_export("<p>$variant html</p>", true),
            ModuleFieldType::Integer => $updated ? '8' : '7',
            ModuleFieldType::Decimal => var_export($this->decimalSample($updated), true),
            ModuleFieldType::Boolean => '1',
            ModuleFieldType::Date, ModuleFieldType::PublicationDate => $updated ? "'20-05-2026'" : "'15-04-2026'",
            ModuleFieldType::Datetime => $updated ? "'20-05-2026 18:45'" : "'15-04-2026 10:30'",
            ModuleFieldType::Email => $updated ? "'updated@example.com'" : "'sample@example.com'",
            ModuleFieldType::Document => $this->required ? "'sample.pdf'" : null,
            ModuleFieldType::BelongsTo, ModuleFieldType::Image => $updated ? '$record->'.$this->column() : '$'.$this->name.'->id',
        };
    }

    /**
     * The stored value of the store payload a test can assert on beyond the marker, or null.
     */
    public function storedValueAssertion(): ?string
    {
        return match ($this->type) {
            ModuleFieldType::Datetime => "'2026-04-15 10:30:00'",
            ModuleFieldType::Image => '$'.$this->name.'->id',
            default => null,
        };
    }

    public function isPayloadMarker(): bool
    {
        return in_array($this->type, [ModuleFieldType::String, ModuleFieldType::Email, ModuleFieldType::Text, ModuleFieldType::Html], true);
    }

    /**
     * The statement creating the related record the store test posts, or null.
     */
    public function testArrangement(): ?string
    {
        return match ($this->type) {
            ModuleFieldType::Image => '$'.$this->name.' = Media::factory()->library()->create();',
            ModuleFieldType::BelongsTo => '$'.$this->name.' = '.class_basename((string) $this->model).'::factory()->create('
                .($this->domain !== null ? "['domain' => ".var_export($this->domain, true).']' : '').');',
            default => null,
        };
    }
}
