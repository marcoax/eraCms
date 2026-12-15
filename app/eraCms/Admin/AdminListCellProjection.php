<?php

namespace App\eraCms\Admin;

use App\eraCms\Admin\Decorators\AdminDecorator;
use App\eraCms\Admin\Decorators\AdminListViewComponent;
use App\eraCms\Admin\Dictionary\ListFieldType;
use App\eraCms\Admin\Dictionary\ListMobileRole;
use App\eraCms\Admin\Dictionary\UnknownListFieldTypeException;
use App\eraCms\Admin\Helpers\AdminListCell;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Stringable;

/**
 * The one place a list column's type turns a record into a cell: its value, links, edit metadata
 * and the text that names the record. Custom and readonly columns stay Blade extensions.
 *
 * One instance serves one response, so editable relation options load once per column and only
 * when a row needs them.
 *
 * @phpstan-type CellContent array{value: mixed, text?: ?string, options?: list<array{value: string, label: string}>, url?: ?string, thumbnail?: ?string}
 */
final class AdminListCellProjection
{
    private const string DEFAULT_DATE_FORMAT = 'd/m/Y';

    /** @var array<string, list<array{value: string, label: string}>> */
    private array $relationOptions = [];

    /**
     * @param  Collection<int|string, array<string, mixed>|string>  $fields  the columns the admin user may see
     */
    public function __construct(private readonly AdminSectionConfig $section, private readonly Collection $fields) {}

    /**
     * @return list<AdminListCell>
     */
    public function cells(object $article): array
    {
        return $this->fields
            ->map(fn (array|string $field, int|string $key): AdminListCell => $this->cell($article, $field, $key))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>|string  $field
     */
    private function cell(object $article, array|string $field, int|string $key): AdminListCell
    {
        $mobile = ListMobileRole::forColumn($field, $key);
        if (! is_array($field)) {
            return $this->standardCell($field, $mobile, $article->$field, $this->plainText($article->$field));
        }

        $column = (string) $key;
        $configuredType = (string) ($field['type'] ?? '');
        $type = ListFieldType::tryFrom($configuredType) ?? throw new UnknownListFieldTypeException($configuredType);
        if ($type === ListFieldType::CUSTOM || $type === ListFieldType::READONLY) {
            $html = (string) new AdminListViewComponent($article, $field)->setSectionConfig($this->section)->render();

            return new AdminListCell(['column' => $column, 'kind' => 'blade', 'html' => $html], $html, $mobile);
        }

        $source = isset($field['relation']) ? $article->{$field['relation']} : $article;
        $raw = data_get($source, $field['field']);
        $content = match ($type) {
            ListFieldType::BOOLEAN => ['value' => $source === null ? null : (bool) $raw],
            ListFieldType::RELATION => $this->relationContent($article, $source, $column, $field),
            ListFieldType::DATE => $this->dateContent($article->{$field['field']}, $field),
            ListFieldType::LOCALE => ['value' => $raw, 'url' => asset(config('eraCms.admin.path.assets').'website/images/flags/'.$raw.'.png')],
            ListFieldType::IMAGE => $this->imageContent($article, $article->{$field['field']}, $field['field']),
            ListFieldType::RELATION_IMAGE => $this->imageContent($article, $source ? $source->{$field['field']} : '', $field['field']),
            ListFieldType::UPLOAD => [
                'value' => $raw,
                'url' => $raw ? ma_get_upload_from_repository($raw) : null,
                'text' => $raw !== null && $raw !== '' ? trans('admin.label.download') : null,
            ],
            ListFieldType::EDITABLE, ListFieldType::COLOR => ['value' => $raw],
            ListFieldType::TEXT, ListFieldType::STRING, ListFieldType::INTEGER, ListFieldType::GROUP_BY_SEPARATOR => $this->textContent($article, $field),
        };

        return $this->standardCell($column, $mobile, ...[...$content, 'edit' => $this->edit($article, $field, $type, $source)]);
    }

    /**
     * @param  array<string, mixed>  $field
     * @return CellContent
     */
    private function relationContent(object $article, mixed $source, string $column, array $field): array
    {
        if ($field['editable'] ?? false) {
            $value = $article->{$field['field']};
            $options = $this->relationOptions($column, $field);

            return ['value' => $value, 'options' => $options, 'text' => collect($options)->firstWhere('value', '===', (string) $value)['label'] ?? (string) $value];
        }

        if ($field['multiple'] ?? false) {
            $captions = $source?->pluck($field['field'])->sortBy($field['field'])->values() ?? collect();

            return ['value' => $captions->all(), 'text' => e($captions->map($this->plainText(...))->implode(' '))];
        }

        $value = $source?->{$field['field']};

        return ['value' => $value, 'text' => $this->plainText($value)];
    }

    /**
     * @param  array<string, mixed>  $field
     * @return CellContent
     */
    private function dateContent(mixed $date, array $field): array
    {
        $formatted = $date ? Carbon::parse($date)->format((string) data_get($field, 'format', self::DEFAULT_DATE_FORMAT)) : null;

        return ['value' => $formatted, 'text' => $formatted];
    }

    /**
     * @return CellContent
     */
    private function imageContent(object $article, mixed $image, string $name): array
    {
        if ($image === null || $image === '') {
            return ['value' => $image];
        }

        $fieldspec = data_get($article->getFieldspec(), $name);

        return [
            'value' => $image,
            'url' => ma_get_file_from_storage($image, data_get($fieldspec, 'disk'), data_get($fieldspec, 'folder')),
            'thumbnail' => era_image_url($image, config('eraCms.image.admin'), data_get($fieldspec, 'folder')),
        ];
    }

    /**
     * @param  array<string, mixed>  $field
     * @return CellContent
     */
    private function textContent(object $article, array $field): array
    {
        $value = data_get($field, 'locale')
            ? $article->translate($field['locale'])->{$field['field']}
            : data_get($article, $field['field']);

        return ['value' => $value, 'text' => $this->plainText($value)];
    }

    /**
     * @param  array<string, mixed>  $field
     * @return ?array{url: string, method: string, field: string}
     */
    private function edit(object $article, array $field, ListFieldType $type, mixed $source): ?array
    {
        $editable = match ($type) {
            ListFieldType::EDITABLE => true,
            ListFieldType::RELATION => (bool) ($field['editable'] ?? false),
            ListFieldType::BOOLEAN => ($field['editable'] ?? false) && $source !== null,
            default => false,
        };

        return $editable
            ? ['url' => route('admin.api.list_field', ['section' => $this->section->section, 'id' => $article->getKey()]), 'method' => 'PATCH', 'field' => $field['field']]
            : null;
    }

    /**
     * @param  list<array{value: string, label: string}>  $options
     * @param  ?array{url: string, method: string, field: string}  $edit
     */
    private function standardCell(string $column, ListMobileRole $mobile, mixed $value, ?string $text = null, array $options = [], ?string $url = null, ?string $thumbnail = null, ?array $edit = null): AdminListCell
    {
        return new AdminListCell([
            'column' => $column, 'kind' => 'standard',
            'value' => is_array($value) ? array_values(array_map($this->textValue(...), $value)) : (is_bool($value) ? $value : $this->textValue($value)),
            'options' => $options, 'url' => $url, 'thumbnail' => $thumbnail, 'edit' => $edit,
        ], $text, $mobile);
    }

    /**
     * @param  array<string, mixed>  $field
     * @return list<array{value: string, label: string}>
     */
    private function relationOptions(string $column, array $field): array
    {
        if (! isset($this->relationOptions[$column])) {
            $options = [];
            if (! empty($field['label_empty'])) {
                $options[] = ['value' => '', 'label' => (string) $field['label_empty']];
            }
            foreach (new AdminDecorator()->getRelation($field) as $option) {
                $options[] = ['value' => (string) $option->{$field['foreign_key']}, 'label' => (string) $option->{$field['label_key']}];
            }
            $this->relationOptions[$column] = $options;
        }

        return $this->relationOptions[$column];
    }

    /**
     * The text a value reads as when it names the record; unlike the response value, any string-like object counts.
     */
    private function plainText(mixed $value): ?string
    {
        return is_scalar($value) || $value instanceof Stringable ? (string) $value : null;
    }

    private function textValue(mixed $value): ?string
    {
        return is_scalar($value) || $value instanceof DateTimeInterface ? (string) $value : null;
    }
}
