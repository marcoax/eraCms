<?php

namespace App\eraCms\Tools;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Searchable\SearchableQueryStringParameters;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * The URLs of the administration panel.
 *
 * A URL is the configured admin path, the action segment, the section key and,
 * when the action works on one record, its id. The key is the plural of the
 * model name unless the caller names the section explicitly. The filters of
 * the page the operator comes from travel along as the query string, so that
 * following a link and coming back lands on the same list.
 */
class AdminUrl
{
    use SearchableQueryStringParameters;

    public function basePath(): string
    {
        return config('eraCms.admin.option.path');
    }

    public function action(string $segment): string
    {
        return $this->basePath().$segment;
    }

    /**
     * The filtered list return URL after a mutation: current query values override the previous page's filters.
     */
    public function returnToList(AdminSectionConfig $section): string
    {
        return URL::to($this->action('/list').'/'.$section->section
            .$this->getSearchQueryStringParameters($section->listQueryStringParameters()));
    }

    /**
     * The absolute URL of one admin action on one model.
     *
     * `$model` is either an object or the model name; `$id` is the trailing
     * segment, which is the record for most actions and the format for the
     * export. `$extraParameters` lists the query string parameters carried
     * over from the current request.
     *
     * @param  array<int, string>  $extraParameters
     */
    public function to(string $segment, string|object $model, array $extraParameters = [], string|int $id = ''): string
    {
        $modelName = is_object($model) ? class_basename($model) : $model;

        return $this->toSection($segment, Str::plural(strtolower($modelName)), $extraParameters, $id);
    }

    /**
     * The absolute URL of one admin action on one configured section.
     *
     * Two sections may share a model (`custom_resources` and `examples` both
     * name `Example`): an action that targets a section explicitly links to that
     * section, where `to()` can only derive the key from the model.
     *
     * @param  array<int, string>  $extraParameters
     */
    public function toSection(string $segment, string $section, array $extraParameters = [], string|int $id = ''): string
    {
        $url = $this->action($segment).'/'.$section;

        if ($id) {
            $url .= '/'.$id;
        }

        return URL::to($url.$this->extractAllowedQueryStringParameters($extraParameters));
    }
}
