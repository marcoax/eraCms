<?php

namespace App\Console\Commands;

use App\Console\Commands\Support\SeoCommand;

/** Read the configured SEO sources of one saved page and locale, without translation fallbacks. */
class SeoPage extends SeoCommand
{
    protected $signature = 'seo:page {--id= : Opaque section:record identifier} {--locale= : Configured content locale} {--json : Output the SEO protocol JSON}';

    protected $description = 'Read page sources for the local SEO assistant';

    protected function result(string $locale): array
    {
        [$section, $record] = $this->record($this->option('id'));
        $page = $this->page($section, $record, $locale);
        $values = [];
        foreach ($section->sourceFields as $field) {
            $values[$field] = in_array($field, $record->translatedAttributes ?? [], true) && method_exists($record, 'translate')
                ? $record->translate($locale, false)?->getAttribute($field) : $record->getAttribute($field);
        }

        return [
            'id' => $page['id'], 'locale' => $locale, 'url' => $page['url'],
            'sources' => (object) $section->sources($values)->texts, 'seo' => $page['seo'],
        ];
    }
}
