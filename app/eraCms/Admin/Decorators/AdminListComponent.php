<?php

namespace App\eraCms\Admin\Decorators;

use App\eraCms\Domain\Admin\AdminSectionConfig;

/**
 * Draws a custom or readonly list column through `AdminListViewComponent`.
 *
 * The public methods below are the surface the `admin.list.custom` and `admin.list.readonly` views,
 * and an installation's own versions of them, read.
 */
abstract class AdminListComponent
{
    /** @var object the model whose row is being drawn */
    protected object $model;

    /** @var array<string, mixed> the column as the section configuration writes it */
    protected array $item;

    /** @var ?AdminSectionConfig the section the column belongs to */
    protected ?AdminSectionConfig $section = null;

    /** @var mixed the model's field specification for this column */
    protected mixed $fieldspec;

    protected string $field;

    /**
     * @param  array<string, mixed>  $item
     */
    public function __construct(object $model, array $item)
    {
        $this->model = $model;
        $this->item = $item;
        $this->field = $item['field'];
        $this->fieldspec = data_get($model->getFieldspec(), $this->field);
    }

    abstract public function render(): mixed;

    public function setSectionConfig(AdminSectionConfig $section): static
    {
        $this->section = $section;

        return $this;
    }

    public function getValue(): mixed
    {
        return $this->model->{$this->field};
    }

    public function getField(): string
    {
        return $this->field;
    }

    public function getId(): mixed
    {
        return $this->model->id;
    }

    public function isEditable(): mixed
    {
        return data_get($this->item, 'editable');
    }

    public function getItemProperty(string $property): mixed
    {
        return data_get($this->item, $property);
    }

    public function getSectionModelName(): string
    {
        return $this->section?->modelName() ?? '';
    }

    public function listFieldUrl(): string
    {
        return route('admin.api.list_field', ['section' => $this->section?->section, 'id' => $this->model->id]);
    }

    protected function getFieldSpecProperty(string $property): mixed
    {
        return data_get($this->fieldspec, $property);
    }
}
