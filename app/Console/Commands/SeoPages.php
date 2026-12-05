<?php

namespace App\Console\Commands;

use App\Console\Commands\Support\SeoCommand;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Searchable\SearchService;
use Illuminate\Http\Request;

/** List saved SEO pages in configured Admin Section order, without generating missing permalinks. */
class SeoPages extends SeoCommand
{
    protected $signature = 'seo:pages {--locale= : Configured content locale} {--json : Output the SEO protocol JSON}';

    protected $description = 'List SEO pages for the local SEO assistant';

    protected function result(string $locale): array
    {
        $items = [];
        $limits = [];
        foreach (AdminSectionConfig::sectionsWithSeoSuggestion() as $key) {
            $section = $this->section($key);
            $limits = ['title' => $section->titleMaxLength(), 'description' => $section->descriptionMaxLength()];
            $query = new SearchService($section->context->model(), $section->context->config)->handle(new Request);
            foreach ($query->lazy() as $record) {
                $items[] = $this->page($section, $record, $locale);
            }
        }

        return ['limits' => (object) $limits, 'items' => $items];
    }
}
