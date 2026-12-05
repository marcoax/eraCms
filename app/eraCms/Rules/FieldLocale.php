<?php

namespace App\eraCms\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class FieldLocale implements ValidationRule
{
    private string $current_locale;

    public function __construct()
    {
        $this->current_locale = app()->getLocale();
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach (config('app.locales') as $locale => $code) {
            if ($locale != $this->current_locale) {
                $field_locale = $attribute.'_'.$locale;
                if (request()->get($field_locale) == '') {
                    $fail('All the :attribute fields are required');

                    return;
                }
            }
        }
    }
}
