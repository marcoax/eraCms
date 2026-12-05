<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use App\eraCms\Admin\AdminSeoPreview;
use Illuminate\Support\Str;

class SelectBaseComponent extends AdminFormBaseComponent
{
    protected string $active = 'active';

    protected mixed $selected;

    public function get($obj, $field, $selItem = '', $selectedArray = ''): string
    {
        $a = data_get($this->property, 'foreign_key', 'id');
        $b = data_get($this->property, 'label_key', 'name');
        $isRequired = data_get($this->property, 'required', false);
        $emptyLabel = data_get($this->property, 'nullLabel', 'Select '.$this->property['label']);
        $multiple = (data_get($this->property, 'multiple', '')) ? 'multiple' : '';
        $cssClass = data_get($this->property, 'cssClass', '');
        $useSelectize = Str::of($cssClass)->contains('selectize');
        $control = $this->controlAttributes()->merge(['id' => $field]);

        if (data_get($this->property, 'hidden') == 1) {
            if ($multiple) {
                $html = '<select class="form-select hidden" id="'.$field.'" name="'.$field.'[]" '.$multiple." >\n";
            } else {
                $html = '<select class="form-select hidden" id="'.$field.'" name="'.$field."\" >\n";
            }
        } else {
            if ($multiple) {
                $html = '<select data-placeholder="'.trans('admin.message.select_an_option').'" class="form-control selectizemulti" '.$control.' name="'.$field.'[]" '.$multiple.">\n";
            } elseif (Str::of($cssClass)->contains('selectize')) {
                $html = '<select data-placeholder="'.$emptyLabel.'" class="form-control  '.$cssClass.' " '.$control.' name="'.$field."\" >\n";
            } else {
                $html = '<select class="form-select  '.$cssClass.' " '.$control.' name="'.$field."\" >\n";
            }
        }

        if ($useSelectize || $multiple == '') {
            $html .= "<option value=\"\"></option>\n";
        } elseif ($isRequired == false) {
            $html .= '<option value="">'.$emptyLabel.'</option>';
        }
        if (! $obj) {
            return $html;
        }
        foreach ($obj as $item) {
            $selected = ($selItem == $item->$a || (is_array($selectedArray) && in_array($item->$a,
                $selectedArray))) ? 'selected' : '';
            $html .= '<option value="'.$item->$a.'" '.$selected.'>'.$item->$b."</option>\n";
        }
        $html .= "</select>\n";
        $previewChoices = $this->model && data_get($this->property, 'seo_preview')
            ? AdminSeoPreview::forRelationChoices($this->model, $field, $obj, $a) : null;
        if ($previewChoices !== null) {
            $html .= '<span hidden data-seo-preview-field="'.e($field).'" data-seo-preview-choices="'.e(json_encode($previewChoices)).'"></span>';
        }

        return $html;
    }

    public function selected(): mixed
    {
        return $this->selected = (data_get($this->property, 'relation_name') != '') ? $this->model->{$this->property['relation_name']}->pluck('id')->toArray() : '';
    }
}
