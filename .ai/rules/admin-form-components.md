---
paths:
  - 'app/eraCms/Admin/Decorators/AdminForm/**'
---

# Admin form components

## A component renders the value it is given, it never invents one
A component answers *how this value is written*, never *which value*. When the column is empty the field renders empty — an invented fallback reaches the edit form too, where it hands the editor a value nobody chose and persists it on the next save.

`DateComponent` did exactly that: its empty branch returned today, so a record with a `NULL` date opened prefilled, and saving it for an unrelated reason stored the date the form happened to be opened on.

## Proposing a value belongs to `default_value`
`AdminForm::renderField()` substitutes `default_value` into the value only while the model has no id:

```php
$value = (isset($property['default_value']) && empty($this->model->id)) ? $property['default_value'] : $value;
```

So a default declared in the field spec reaches a create form and leaves existing records alone — which is the only place a proposed value is ever wanted. Declare it there, where a reader can see which field proposes what:

```php
->addStartItem('date', new DatePickerObject(required: true, default_value: Carbon::now()->format('d-m-Y')))
```

`getFieldSpec()` is rebuilt per request, so `Carbon::now()` is genuinely today rather than a date frozen at deploy.

Dates are declared in `d-m-Y`. The component path parses the default through `Carbon::parse()` and would accept anything, but `date_range.blade.php` prints it verbatim, so only the display format works on both.

## `default_value` does not travel in `$properties`
It is merged into `$value` by the line above, before the component runs. `input.blade.php` never sees it and does not need to. `date_range.blade.php` reads `$properties['default_value']` because it renders through `ViewComponent`, a different path — do not generalise from it.
