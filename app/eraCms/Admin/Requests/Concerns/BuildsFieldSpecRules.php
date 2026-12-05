<?php

namespace App\eraCms\Admin\Requests\Concerns;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\FormProcessing\AdminFormWriteContext;
use Closure;
use Illuminate\Contracts\Validation\CompilableRules;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Turns the validation entries of a field spec into Laravel validation rules.
 *
 * The only entry that needs translating is `is_unique`: the field spec cannot
 * name a table, so the marker is expanded here, where the model being validated
 * is already known.
 */
trait BuildsFieldSpecRules
{
    private const UNIQUE_MARKER = 'is_unique';

    abstract public function getModelObject(): mixed;

    /**
     * @param  array<array-key, mixed>|string  $validationRules
     */
    protected function handleValidationRules(array|string $validationRules, string $key): void
    {
        if (is_array($validationRules)) {
            foreach ($validationRules as $item => $value) {
                (is_string($item))
                    ? $this->addRule($item, $value)
                    : $this->addRule($key, $validationRules);
            }
        } else {
            $this->addRule($key, $validationRules);
        }
    }

    /**
     * Holds every multiple relation to the options its form renders: an id the form
     * filters out (a `su` role for an admin) fails the field instead of being saved.
     */
    protected function addRelationOptionRules(Model&HasFieldSpec $model): void
    {
        $context = AdminFormWriteContext::for($this, $model);

        foreach (array_keys($context->multipleRelations()) as $field) {
            $existing = $this->rules[$field] ?? [];
            $rules = is_string($existing) ? explode('|', $existing) : (is_array($existing) ? $existing : [$existing]);

            $this->rules[$field] = [...$rules, function (string $attribute, mixed $value, Closure $fail) use ($context, $field): void {
                $submitted = array_map(strval(...), array_filter((array) $value, is_scalar(...)));

                if ($submitted !== [] && array_diff($submitted, $context->relationOptionKeys($field)) !== []) {
                    $fail('validation.in')->translate();
                }
            }];
        }
    }

    /**
     * A `Rule::forEach()` stands alone: it sets every rule of the array items it
     * reaches, so it is kept whole rather than listed.
     *
     * @param  array<array-key, mixed>|string|CompilableRules  $validationRules
     */
    protected function addRule(string $key, array|string|CompilableRules $validationRules = 'required'): void
    {
        $this->rules[$key] = $this->expandUniqueMarker($key, $validationRules);
    }

    private function expandUniqueMarker(string $column, array|string|CompilableRules $validationRules): mixed
    {
        if ($validationRules instanceof CompilableRules) {
            return $validationRules;
        }

        $rules = is_string($validationRules) ? explode('|', $validationRules) : $validationRules;

        if (! in_array(self::UNIQUE_MARKER, $rules, true)) {
            return $validationRules;
        }

        return array_map(
            fn (mixed $rule): mixed => $rule === self::UNIQUE_MARKER ? $this->uniqueRule($column) : $rule,
            $rules
        );
    }

    private function uniqueRule(string $column): Unique
    {
        $rule = Rule::unique($this->getModelObject()->getTable(), $column);
        $id = $this->route('id');

        return is_scalar($id) && (string) $id !== '' ? $rule->ignore($id) : $rule;
    }
}
