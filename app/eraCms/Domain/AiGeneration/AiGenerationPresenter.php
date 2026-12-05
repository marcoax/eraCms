<?php

namespace App\eraCms\Domain\AiGeneration;

use Illuminate\Database\Eloquent\Casts\Attribute;

trait AiGenerationPresenter
{
    /**
     * @return Attribute<string, never>
     */
    protected function featureDisplay(): Attribute
    {
        return new Attribute(
            get: fn (): string => trans('admin.label.ai_feature_'.$this->feature->value),
        );
    }

    /**
     * @return Attribute<string, never>
     */
    protected function statusDisplay(): Attribute
    {
        return new Attribute(
            get: fn (): string => trans('admin.label.ai_generation_'.$this->status),
        );
    }

    /**
     * @return Attribute<string, never>
     */
    protected function localesDisplay(): Attribute
    {
        return new Attribute(
            get: fn (): string => implode(', ', $this->locales),
        );
    }
}
