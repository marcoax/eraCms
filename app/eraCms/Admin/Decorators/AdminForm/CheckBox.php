<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class CheckBox extends AdminFormBaseComponent
{
    protected string $active = 'active';

    protected string $booleanInputId;

    protected string $checkedYes;

    protected string $checkedNo;

    public function render($value, $key): Factory|View|\Illuminate\View\View
    {
        $this->modelName = strtolower(class_basename($this->model));
        $this->booleanInputId = $key.'_'.$this->modelName.'_'.$this->model->getKey();
        $this->checkedYes = ($value == '1') ? 'checked' : '';
        $this->checkedNo = ($value != '1') ? 'checked' : '';
        /* ConvertEmptyStringsToNull can turn an empty selection into null; the control expects 0. */
        $value = ($value === null) ? 0 : $value;

        return view('components.admin.form.check-box', ['key' => $key, 'value' => $value, 'properties' => $this->field_properties(), 'group' => $this->groupAttributes('radiogroup')]);
    }

    public function field_properties(): array
    {
        $cssClass = data_get($this->property, 'cssClass', '');
        $this->field_properties['class'] = 'form-control '.$cssClass;
        $this->field_properties['booleanInputId'] = $this->booleanInputId;
        $this->field_properties['checkedYes'] = $this->checkedYes;
        $this->field_properties['checkedNo'] = $this->checkedNo;

        return $this->field_properties;
    }
}
