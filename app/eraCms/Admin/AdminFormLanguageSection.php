<?php

namespace App\eraCms\Admin;

use App\eraCms\Admin\Contracts\FieldRenderer;
use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Dictionary\FormFieldGroup;
use App\eraCms\Translatable\SecondaryLocales;
use App\eraCms\Translatable\TranslatedField;
use Illuminate\Database\Eloquent\Model;

readonly class AdminFormLanguageSection
{
    public function __construct(private FieldRenderer $renderer) {}

    /**
     * @return array<int, string>
     */
    public function selectorFields(Model&HasFieldSpec $model, bool $showSeo): array
    {
        if (SecondaryLocales::all() === []) {
            return [];
        }

        $translatedAttributes = $model->translatedAttributes ?? [];

        return array_values(array_filter(
            array_keys($model->getFieldSpec()),
            fn (string $key): bool => in_array($key, $translatedAttributes, true) && FormFieldGroup::of($key) === FormFieldGroup::shown($showSeo),
        ));
    }

    /**
     * The field spec without the rows the selector splits: a row holding both
     * selector fields and other fields would lose half of itself to the panels,
     * so each of its fields takes a row of its own.
     *
     * @param  array<string, array<string, mixed>>  $fieldSpec
     * @param  array<int, string>  $selectorFields
     * @return array<string, array<string, mixed>>
     */
    public function withoutSplitRows(array $fieldSpec, array $selectorFields): array
    {
        $row = [];

        foreach ($fieldSpec as $key => $property) {
            if (! isset($property['row-item'])) {
                continue;
            }

            $row = $property['row-item'] === 'start' ? [$key] : [...$row, $key];

            if ($property['row-item'] !== 'stop') {
                continue;
            }

            $inSelector = count(array_intersect($row, $selectorFields));

            if ($inSelector > 0 && $inSelector < count($row)) {
                foreach ($row as $rowKey) {
                    unset($fieldSpec[$rowKey]['row-item']);
                }
            }
        }

        return $fieldSpec;
    }

    public function selectorPanels(Model&HasFieldSpec $model, bool $showSeo): string
    {
        $selectorFields = $this->selectorFields($model, $showSeo);
        $fieldSpec = $this->withoutSplitRows($model->getFieldSpec(), $selectorFields);
        $defaultLocale = config('app.locale');
        $html = '';

        foreach (array_keys($this->selectorLocales()) as $locale) {
            $html .= '<tabs-content value="'.$locale.'" lang="'.$locale.'" force-mount class="p-0">';

            foreach ($selectorFields as $attribute) {
                $name = TranslatedField::name($model, $attribute, $locale);
                $value = TranslatedField::value($model, $attribute, $locale);
                $html .= $locale === $defaultLocale
                    ? $this->renderer->renderField($fieldSpec[$attribute], $name, $value)
                    : $this->renderer->renderField($fieldSpec[$attribute], $name, $value ?? '', $locale);
            }

            $html .= '</tabs-content>';
        }

        return $html;
    }

    /**
     * Wrap the rendered form in the language selector; the seo half
     * shows it as the header of its "Search engines" card.
     *
     * `$localeAware` is rendered above the panels and `$actions` in the card
     * header; both read the selected locale as the `locale` slot prop.
     * `$seoStatuses` makes every language tab show its live SEO status.
     *
     * @param  array<string, array{label: string, status: string, title: string, description: string, noIndex: string}>|null  $seoStatuses
     */
    public function selector(string $content, bool $showSeo, string $localeAware = '', string $actions = '', ?array $seoStatuses = null): string
    {
        return (string) view('admin.inputs.locale_tabs', [
            'locales' => $this->selectorLocales(),
            'initialLocale' => $showSeo && is_string(request()->query('seo_locale'))
                && array_key_exists(request()->query('seo_locale'), $this->selectorLocales())
                    ? request()->query('seo_locale') : null,
            'heading' => $showSeo ? trans('admin.seo.search_engines') : '',
            'description' => $showSeo ? trans('admin.seo.search_engines_hint') : '',
            'content' => $content,
            'localeAware' => $localeAware,
            'actions' => $actions,
            'seoStatuses' => $seoStatuses,
            // the seo half's preview binds the selected locale even without the other slot parts
            'scopedSlot' => $showSeo || $localeAware !== '' || $actions !== '',
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function selectorLocales(): array
    {
        return TranslatedField::locales();
    }
}
