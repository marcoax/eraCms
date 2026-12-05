<?php

namespace App\eraCms\Admin\Decorators;

use App\eraCms\Admin\Decorators\DataFieldType\BaseDataType;
use App\eraCms\Tools\ValueObject\Form\DataFormObject;
use App\eraCms\Tools\ValueObject\Form\DataTypeObject;
use App\eraCms\Tools\ValueObject\Form\IdObject;
use Illuminate\Support\Facades\Lang;

class DataTypeFactory
{
    /**
     * @param  array<string, array<string, mixed>>  $fieldspec
     */
    public function __construct(private array $fieldspec) {}

    public function addId(?string $key = 'id', ?string $label = ''): static
    {
        $options = new IdObject;
        $itemLabel = $this->getItemLabel($label, $key);
        $this->fieldspec[$key] = BaseDataType::mergeOptions($options->toArray(), ['label' => $itemLabel]);

        return $this;
    }

    /**
     * @param  array<string, mixed>|DataFormObject  $dataType
     */
    public function add(string $key, array|DataFormObject $dataType, ?string $label = ''): static
    {
        $options = $this->castDataType($dataType);
        $itemLabel = $this->getItemLabel($label, $key);
        $this->fieldspec[$key] = BaseDataType::mergeOptions($options, ['label' => $itemLabel]);

        return $this;
    }

    /**
     * @param  array<mixed>  $validationRules
     */
    public function addValidation(string $key, array $validationRules): static
    {
        $this->fieldspec[$key]['validation'] = $validationRules;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $dataType
     */
    public function addRaw(string $key, array $dataType): static
    {

        $this->fieldspec[$key] = $dataType;

        return $this;
    }

    /**
     * @param  array<string, array<string, mixed>>  $dataType
     */
    public function addWidgets(array $dataType, bool $condition = true): static
    {
        if ($condition) {
            $this->fieldspec = BaseDataType::mergeOptions($this->fieldspec, $dataType);
        }

        return $this;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function addWidgetsComponent(string $key, DataFormObject|DataTypeObject $dataType, array $options = []): static
    {
        return $this->add($key, BaseDataType::mergeOptions($dataType->toArray(), $options), data_get($dataType, 'label'));
    }

    /**
     * @param  DataFormObject|array<string, mixed>  $cssClasses
     */
    public function addStyle(string $key, DataFormObject|array $cssClasses = []): DataTypeFactory
    {
        foreach ($cssClasses as $cssClasse => $value) {
            $this->fieldspec[$key][$cssClasse] = $value;
        }

        return $this;
    }

    /**
     * @param  array<string, mixed>|DataFormObject  $dataType
     */
    public function addStartItem(string $key, array|DataFormObject $dataType, string $label = ''): static
    {

        $options = $this->castDataType($dataType);
        $dataType = BaseDataType::mergeOptions($options, [
            'cssClassElement' => $options['cssClassElement'] ?? 'col-span-12 md:col-span-4',
            'cssClassElementModal' => $options['cssClassElementModal'] ?? 'col-span-12 md:col-span-6',
            'row-item' => 'start',
        ]);
        $this->add($key, $dataType, $label);

        return $this;
    }

    /**
     * @param  array<string, mixed>|DataFormObject  $dataType
     */
    public function addRowItem(string $key, array|DataFormObject $dataType, string $label = ''): static
    {
        $options = $this->castDataType($dataType);
        $dataType = BaseDataType::mergeOptions($options, [
            'cssClassElement' => $options['cssClassElement'] ?? 'col-span-12 md:col-span-4',
            'row-item' => 'column',
        ]);
        $this->add($key, $dataType, $label);

        return $this;
    }

    /**
     * @param  array<string, mixed>|DataFormObject  $dataType
     */
    public function addStopItem(string $key, array|DataFormObject $dataType, string $label = ''): static
    {

        $options = $this->castDataType($dataType);
        $dataType = BaseDataType::mergeOptions($options, [
            'cssClassElement' => $options['cssClassElement'] ?? 'col-span-12 md:col-span-4',
            'cssClassElementModal' => $options['cssClassElementModal'] ?? 'col-span-12 md:col-span-6',
            'row-item' => 'stop',
        ]);
        $this->add($key, $dataType, $label);

        return $this;
    }

    /**
     * @param  array<string, mixed>  $dataType
     * @param  array<string, mixed>  $option
     * @return array<string, mixed>
     */
    public function merge(array $dataType, array $option): array
    {
        return BaseDataType::mergeOptions($dataType, $option);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function get(): array
    {
        return $this->fieldspec;
    }

    /**
     * @return string|array<mixed>
     */
    private function getItemLabel(?string $label, string $key): string|array
    {
        $guessItemLabel = ($label != '') ? $label : $key;

        return Lang::has('admin.label.'.$guessItemLabel) ? Lang::get('admin.label.'.$guessItemLabel) : $guessItemLabel;
    }

    /**
     * @param  DataFormObject|array<string, mixed>  $dataType
     * @return array<string, mixed>
     */
    private function castDataType(DataFormObject|array $dataType): array
    {
        if ($dataType instanceof DataFormObject) {

            return $dataType->toArray();
        }

        return $dataType;
    }
}
