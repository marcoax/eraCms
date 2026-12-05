<?php

namespace App\Console\Commands;

use App\Console\Commands\Support\SeoCommand;
use App\eraCms\Admin\Dictionary\SeoLanguageStatus;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Apply supplied SEO fields to an existing translation, never creating one or using fallback. */
class SeoApply extends SeoCommand
{
    protected $signature = 'seo:apply {--id= : Opaque section:record identifier} {--locale= : Configured content locale} {--title= : SEO title, including an explicit empty value} {--description= : SEO description, including an explicit empty value} {--json : Output the SEO protocol JSON}';

    protected $description = 'Save SEO fields for the local SEO assistant';

    protected function result(string $locale): array
    {
        [, $record] = $this->record($this->option('id'));
        if (! method_exists($record, 'translate')) {
            throw new InvalidArgumentException(trans('seo.invalid_section'));
        }
        $values = [];
        foreach (['title', 'description'] as $field) {
            if ($this->option($field) !== null) {
                $values['seo_'.$field] = $this->option($field);
            }
        }
        if ($values === []) {
            throw new InvalidArgumentException(trans('seo.missing_values'));
        }
        $translation = $record->translate($locale, false);
        if ($translation === null) {
            throw new InvalidArgumentException(trans('seo.missing_translation', ['locale' => $locale]));
        }
        DB::transaction(function () use ($record, $translation, $values): void {
            $translation->forceFill($values);
            $record->save();
        });

        return ['ok' => true, 'seo' => SeoLanguageStatus::valuesForRecord($record, $locale)];
    }
}
