<?php

namespace App\eraCms\Admin\FormProcessing;

use App\eraCms\Sluggable\Slugger;

final readonly class AdminTranslationWriter
{
    public function __construct(private AdminFormWriteContext $context) {}

    public function writeTranslations(): void
    {
        $model = $this->context->model;

        if (! isset($model->translatedAttributes) || $model->translatedAttributes === []) {
            return;
        }

        $sluggableSpecs = $this->context->sluggableSpecs();

        foreach ($this->context->localeCodes() as $locale) {
            foreach ($model->translatedAttributes as $attribute) {
                if (! $this->context->isSubmitted($attribute, $locale)) {
                    continue;
                }

                if (array_key_exists($attribute, $sluggableSpecs)) {
                    $model->translateOrNew($locale)->$attribute = $this->translatedSlug($attribute, $sluggableSpecs[$attribute], $locale);
                } elseif ($this->context->fieldType($attribute) !== 'media') {
                    $model->translateOrNew($locale)->$attribute = $this->context->input($attribute, $locale);
                }
            }

            $model->save();
        }
    }

    /**
     * @param  array<string,mixed>  $slugSpec
     */
    private function translatedSlug(string $attribute, array $slugSpec, string $locale): string
    {
        return (new Slugger)->setSlugAttributes($slugSpec)->sluggyTranslatable(
            $this->context->model,
            $this->context->input($attribute, $locale),
            $this->context->input(data_get($slugSpec, 'field'), $locale),
            $locale,
        );
    }
}
