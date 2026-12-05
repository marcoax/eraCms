<?php

namespace App\View\Components\Ui;

use App\eraCms\Domain\Admin\AdminSuggestField;
use App\eraCms\Domain\Admin\Service\SuggestSearcher;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * This class is used to build a suggestable field (it uses select 2).
 *
 * The field is identified by its section and its key: the remote endpoint reads
 * the model, the columns and the filter from the section configuration, so none
 * of them travel through the markup.
 */
class Suggestable extends Component
{
    public $name;

    public $selected;

    public $class;

    public $section;

    /**
     * Suggestable constructor.
     *
     * @param  $name  ==> input field name, and the configured field key
     * @param  $section  ==> admin section the field belongs to
     * @param  $fieldConfig  ==> the searchable field configuration
     * @param  $selected  ==> the submitted value of the field
     */
    public function __construct($name, $section, public Collection $fieldConfig, ?string $selected = null)
    {
        $this->name = $name;
        $this->section = $section;
        $this->selected = $selected;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|string
     */
    public function render()
    {
        return view('components.ui.suggestable');
    }

    /**
     * The record the submitted value names: the select has no other option to show it with.
     *
     * @return array{id: mixed, value: mixed}|null
     */
    public function selectedOption(): ?array
    {
        if (blank($this->selected)) {
            return null;
        }

        $field = AdminSuggestField::resolve($this->section, $this->name);

        return $field === null ? null : app(SuggestSearcher::class)->findByValue($field, $this->selected);
    }
}
