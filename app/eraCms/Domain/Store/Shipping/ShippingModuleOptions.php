<?php

namespace App\eraCms\Domain\Store\Shipping;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Validator;

/**
 * A ShipmentMethod's options, checked against the option rules of the module submitted with them. Only the options
 * the module declares are accepted, so no undeclared value, credentials included, is ever stored.
 */
class ShippingModuleOptions implements DataAwareRule, ValidationRule
{
    /** Runs on empty options too: a module may require some. */
    public bool $implicit = true;

    /** @var array<string, mixed> */
    private array $data = [];

    public function __construct(private ShippingModuleRegistry $modules) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $moduleId = $this->data['module'] ?? null;
        $module = is_string($moduleId) ? $this->modules->module($moduleId) : null;
        if ($module === null) {
            return;
        }

        $options = $value ?? [];
        if (! is_array($options)) {
            $fail('The :attribute must be a JSON object.');

            return;
        }

        $rules = $module->optionRules();
        $undeclared = array_diff(array_keys($options), array_keys($rules));
        if ($undeclared !== []) {
            $fail('The :attribute contain options the module does not take: '.implode(', ', $undeclared).'.');

            return;
        }

        foreach (Validator::make($options, $rules)->errors()->all() as $message) {
            $fail($message);
        }
    }
}
