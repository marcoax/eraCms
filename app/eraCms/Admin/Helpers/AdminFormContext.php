<?php

namespace App\eraCms\Admin\Helpers;

use App\eraCms\Admin\Dictionary\FormFieldGroup;

trait AdminFormContext
{
    protected $context = null;

    public function context($context): static
    {
        $this->context = $context;

        return $this;
    }

    public function handleContext($key, $property)
    {
        if (self::isInContext($key, $property, $this->context, $this->showSeo)) {
            return true;
        }
    }

    /**
     * @param  array<string, mixed>  $property
     */
    public static function isInContext(string $key, array $property, ?string $context, bool $showSeo): bool
    {
        return FormFieldGroup::of($key) === FormFieldGroup::shown($showSeo) && data_get($property, 'context', null) == $context;
    }
}
