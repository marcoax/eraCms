<?php

namespace App\View\Components\Ui;

use App\eraCms\Admin\Dictionary\SearchFieldType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * This class is used to build a dropdown input for the search section of 'model list'.
 * Class Selectable.
 */
class Selectable extends Component
{
    public $name;

    public $selected;

    public $class;

    public $value;

    public $caption;

    /**
     * Selectable constructor.
     *
     * @param  $name  ==> input field name
     * @param  $fieldConfig  ==> the searchable field configuration
     * @param  $selected  ==> the submitted value of the field
     */
    public function __construct($name, public Collection $fieldConfig, ?string $selected = null)
    {
        $this->name = $name;
        $this->selected = $selected;
        $this->cssClass();
        $this->value = $this->fieldConfig->get('value') ?? 'id';
        $this->caption = $this->fieldConfig->get('field');
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|string
     */
    public function render()
    {
        if (in_array($this->fieldConfig->get('type'), [SearchFieldType::SELECT->value, SearchFieldType::NULL_CHECK->value], true)) {
            return view('components.ui.select');
        }

        return view('components.ui.selectable');
    }

    /**
     * Option values are ids or config keys, the submitted value a string: they are compared as strings.
     */
    public function isSelected(int|string $option): bool
    {
        return $this->selected !== null && (string) $option === $this->selected;
    }

    /**
     * The caption of the empty option: the field's own label.
     */
    public function placeholder(): string
    {
        return trans('admin.label.'.$this->fieldConfig->get('label'));
    }

    public function cssClass()
    {
        $this->class = ' form-control '.$this->fieldConfig->get('cssClass');
    }

    public function items()
    {

        if ($this->fieldConfig->get('type') == 'select') {
            return $this->fieldConfig->get('select_data');
        }

        if ($this->fieldConfig->get('type') == SearchFieldType::NULL_CHECK->value) {
            return SearchFieldType::nullCheckOptions($this->fieldConfig->get('options', []));
        }

        $filter = $this->fieldConfig->get('filter') ?? [];
        $has = $this->fieldConfig->get('has');
        $orderField = $this->fieldConfig->get('order_field') ?? $this->fieldConfig->get('field');
        $order = $this->fieldConfig->get('order') ?? 'ASC';
        $model = getModelFromString($this->fieldConfig->get('model'));

        return (new $model)->newQuery()
            ->when($filter, function ($q, $filter) {
                return $q->where($filter);
            })
            ->when($has, fn (Builder $query, string $relation): Builder => $query->has($relation))
            ->orderby($orderField, $order)
            ->get();
    }
}
