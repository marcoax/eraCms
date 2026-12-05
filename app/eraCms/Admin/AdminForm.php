<?php

namespace App\eraCms\Admin;

use App\eraCms\Admin\Contracts\FieldRenderer;
use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Admin\Dictionary\SeoLanguageStatus;
use App\eraCms\Admin\Helpers\AdminFormContext;
use App\eraCms\Admin\Helpers\AdminFormResolverComponentTrait;
use App\eraCms\Tools\Features;
use App\eraCms\Translatable\TranslatedField;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class AdminForm implements FieldRenderer
{
    public Model&HasFieldSpec $model;

    protected string $html;

    protected bool $showSeo;

    protected bool $relationSeoPreview = false;

    /**
     * @var array<string, mixed>|null
     */
    protected ?array $seoSuggestion = null;

    /**
     * @var array{section: string, modes: list<string>, fields: array<string, array{maxLength: int, html: bool}>}|null
     */
    protected ?array $textRevision = null;

    use AdminFormContext, AdminFormResolverComponentTrait;

    /**
     * @param  array{section: string, modes: list<string>, fields: array<string, array{maxLength: int, html: bool}>}|null  $textRevision  The Text Revision props `AdminSectionViewModel::edit()` passes.
     */
    public function get(Model&HasFieldSpec $model, bool $seoPreview = false, ?array $textRevision = null): Htmlable
    {
        $this->showSeo = false;
        $this->relationSeoPreview = $seoPreview;
        $this->seoSuggestion = null;
        $this->textRevision = $textRevision;
        $this->initForm($model);

        return $this->render();
    }

    /**
     * @param  array<string, mixed>|null  $seoSuggestion  The SEO Suggestion panel props `AdminSectionViewModel::edit()` passes.
     */
    public function getSeo(Model&HasFieldSpec $model, ?array $seoSuggestion = null): Htmlable
    {
        $this->showSeo = true;
        $this->relationSeoPreview = false;
        $this->seoSuggestion = $seoSuggestion;
        $this->textRevision = null;
        $this->initForm($model);

        return $this->render();
    }

    public function render(): Htmlable
    {
        return new HtmlString($this->html);
    }

    protected function initForm(Model&HasFieldSpec $model): void
    {
        $this->html = '';
        $this->model = $model;
        $languageSection = new AdminFormLanguageSection($this);
        $selectorFields = $this->context == '' ? $languageSection->selectorFields($model, $this->showSeo) : [];
        $panelsRendered = false;

        foreach ($languageSection->withoutSplitRows($this->model->getFieldSpec(), $selectorFields) as $key => $property) {
            if (! $this->handleContext($key, $property)) {
                continue;
            }

            if (! in_array($key, $selectorFields, true)) {
                $this->html .= $this->renderField($property, $key, $this->model->$key);
            } elseif (! $panelsRendered) {
                $this->html .= $languageSection->selectorPanels($model, $this->showSeo);
                $panelsRendered = true;
            }
        }

        if ($selectorFields !== [] || ($this->showSeo && $this->context == '' && count(TranslatedField::locales()) > 1)) {
            $this->html = $languageSection->selector(
                $this->seoColumns($panelsRendered || $selectorFields === [] ? $this->html : $this->html.$languageSection->selectorPanels($model, $this->showSeo), 'locale'),
                $this->showSeo,
                $this->seoPlaceholderNotice('locale'),
                $this->seoSuggestionPanel('locale'),
                $this->seoLanguageStatuses(),
            );
        } else {
            $this->html = $this->seoLanguageStatusCard().$this->seoSuggestionPanel(null).$this->seoPlaceholderNotice(null).$this->seoColumns($this->html, null);
        }
    }

    protected function seoColumns(string $fields, ?string $localeBinding): string
    {
        $preview = $this->seoPreview($localeBinding);

        return $preview === '' ? $fields : (string) view('admin.inputs.seo_columns', compact('fields', 'preview'));
    }

    protected function seoPreview(?string $localeBinding): string
    {
        if (! $this->showSeo || $this->context != '' || array_diff(['seo_title', 'seo_description', 'seo_no_index'], array_keys($this->model->getFieldSpec())) !== []
            || ! Features::hasFeature((string) config('eraCms.admin.seo_suggestion.setting'))) {
            return '';
        }

        return (string) view('admin.inputs.seo_preview', [
            'preview' => AdminSeoPreview::forModel($this->model),
            'localeBinding' => $localeBinding,
        ]);
    }

    protected function seoLanguageStatusCard(): string
    {
        $locales = $this->seoLanguageStatuses();

        return $locales === null ? '' : (string) view('admin.inputs.seo_language_status', compact('locales'));
    }

    /**
     * @return array<string, array{label: string, status: string, title: string, description: string, noIndex: string}>|null
     */
    protected function seoLanguageStatuses(): ?array
    {
        if (! $this->showSeo || $this->context != '' || array_diff(['seo_title', 'seo_description', 'seo_no_index'], array_keys($this->model->getFieldSpec())) !== []
            || ! Features::hasFeature((string) config('eraCms.admin.seo_suggestion.setting'))) {
            return null;
        }

        $locales = [];
        foreach (TranslatedField::locales() as $locale => $label) {
            $locales[$locale] = [
                'label' => $label,
                'status' => SeoLanguageStatus::forRecord($this->model, $locale)->value,
                'title' => TranslatedField::name($this->model, 'seo_title', $locale),
                'description' => TranslatedField::name($this->model, 'seo_description', $locale),
                'noIndex' => TranslatedField::name($this->model, 'seo_no_index', $locale),
            ];
        }

        return $locales;
    }

    protected function seoPlaceholderNotice(?string $localeBinding): string
    {
        if ($this->seoSuggestion === null) {
            return '';
        }

        return (string) view('admin.inputs.seo_placeholder_notice', [
            'placeholderLocales' => $this->seoSuggestion['placeholderLocales'] ?? [],
            'localeBinding' => $localeBinding,
        ]);
    }

    protected function seoSuggestionPanel(?string $localeBinding): string
    {
        if ($this->seoSuggestion === null) {
            return '';
        }

        return (string) view('admin.inputs.seo_suggestion_panel', [
            'panel' => $this->seoSuggestion,
            'localeBinding' => $localeBinding,
        ]);
    }

    public function renderField(array $property, string $key, mixed $value = '', string $locale = ''): string
    {
        $value = (isset($property['default_value']) && empty($this->model->id)) ? $property['default_value'] : $value;
        $cssClassElement = data_get($property, 'cssClassElement');

        if (! self::rendersField($property, $this->model)) {
            return '';
        }

        if (! data_get($property, FormInputType::HIDDEN->value)) {
            $property = [...$property, ...$this->accessibilityIds($property, $key)];
        }

        $property['seo_preview'] = $this->relationSeoPreview && $this->context == '';

        // generate component, rendered once: the label needs to know whether it holds the field id
        $formElement = (string) $this->renderComponent($property, $this->model, $key, $value, $locale);
        $property['label_for'] = isset($property['field_id']) && str_contains($formElement, 'id="'.$property['field_id'].'"');

        if (isset($this->textRevision['fields'][$key])) {
            $formElement .= view('admin.inputs.text_revision', ['textRevision' => $this->textRevision, 'field' => $key]);
        }

        return (string) $this->container($property, $formElement, $cssClassElement, $key, $value, $locale);
    }

    /**
     * Keep record visibility in sync with the quick edit modal (resources/js/admin/record-fields.ts).
     *
     * @param  array{lang?: mixed, display?: int|bool|string, saved_record_only?: bool, record_ids_only?: list<int|string>|null, ...}  $property
     */
    public static function rendersField(array $property, Model $record): bool
    {
        if (data_get($property, 'lang') || data_get($property, 'display') != 1) {
            return false;
        }

        if (data_get($property, 'saved_record_only') && ! $record->exists) {
            return false;
        }

        $recordIds = data_get($property, 'record_ids_only');

        return $recordIds === null || ($record->exists && in_array($record->getKey(), $recordIds));
    }

    /**
     * Whether the form of the context renders a field of the record's field spec, passed in so a caller
     * asking for several contexts builds it once: a configured tab shows only then (AdminSectionConfig::tabsFor()).
     *
     * @param  array<string, array<string, mixed>>  $fieldSpec  the record's `getFieldSpec()`
     */
    public static function rendersFieldsOf(string $context, array $fieldSpec, Model $record): bool
    {
        foreach ($fieldSpec as $key => $property) {
            if (self::isInContext($key, $property, $context, showSeo: false) && self::rendersField($property, $record)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The ids tying a field's label and help to its control. The key already carries
     * the locale of a Secondary Locale field (`title_it`), so each locale's copy of a
     * field gets its own id. An upload shows its hint in the dropzone, not as help.
     *
     * @param  array<string, mixed>  $property
     * @return array{field_id: string, label_id: string, help_id: string|null}
     */
    protected function accessibilityIds(array $property, string $key): array
    {
        $fieldId = 'field-'.$key;
        $hintIsHelp = data_get($property, 'hint')
            && ($property['type'] != FormInputType::MEDIA->value || isset($property['cropper']));

        return [
            'field_id' => $fieldId,
            'label_id' => $fieldId.'-label',
            'help_id' => $hintIsHelp ? $fieldId.'-help' : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $property
     */
    public function container(array $property, mixed $formElement, mixed $cssClassElement, string $key, mixed $value, string $locale = ''): mixed
    {
        if (data_get($property, FormInputType::HIDDEN->value)) {
            return $formElement;
        }

        if ($property['type'] == FormInputType::MEDIA->value) {
            return $this->containerMedia($property, $formElement, $cssClassElement, $key, $value, $locale);
        }

        return view('admin.inputs.container',
            [
                'properties' => $property,
                'form_element' => $formElement,
                'css_class' => $cssClassElement,
            ]);
    }

    /**
     * @param  array<string, mixed>  $property
     */
    public function containerMedia(array $property, mixed $formElement, mixed $cssClassElement, string $key, mixed $value, string $locale = ''): View
    {
        return view(
            'admin.inputs.container_media',
            ['properties' => $property,
                'form_element' => $formElement,
                'css_class' => $cssClassElement,
                'key' => $key,
                'value' => $value,
                'model' => $this->model,
                'locale' => $locale,
            ]
        );
    }
}
