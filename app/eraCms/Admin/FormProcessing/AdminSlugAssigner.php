<?php

namespace App\eraCms\Admin\FormProcessing;

use App\eraCms\Sluggable\Slugger;

/**
 * Resolves the untranslated slugs declared in the model's $sluggable map. Translated
 * slugs belong to AdminTranslationWriter, which owns the per-locale attributes.
 */
final readonly class AdminSlugAssigner
{
    public function __construct(private AdminFormWriteContext $context) {}

    public function assignSlugs(): void
    {
        $model = $this->context->model;

        foreach ($this->context->sluggableSpecs() as $slugField => $slugSpec) {
            if (data_get($slugSpec, 'translatable', false)) {
                continue;
            }

            $model->$slugField = (new Slugger)->setSlugAttributes($slugSpec)->sluggy(
                $model,
                $this->context->input($slugField),
                $this->context->input(data_get($slugSpec, 'field')),
            );
        }
    }
}
