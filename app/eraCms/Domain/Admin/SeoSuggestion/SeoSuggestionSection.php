<?php

namespace App\eraCms\Domain\Admin\SeoSuggestion;

use App\eraCms\Admin\Dictionary\SeoLanguageStatus;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Domain\Admin\AdminSectionContext;
use App\eraCms\Domain\Admin\SeoSuggestion\Contracts\SeoSuggestionProvider;
use App\eraCms\Searchable\SearchService;
use App\eraCms\Tools\Features;
use App\eraCms\Translatable\TranslatedField;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * An Admin Section that offers SEO Suggestions, resolved against
 * the section's `seo_suggestion` entry in `list.php`: which fields the suggestions are drawn
 * from and to which roles it is offered, plus the recommended lengths the section's SEO fields already declare.
 */
final readonly class SeoSuggestionSection
{
    /**
     * @param  array<int, string>  $sourceFields
     */
    private function __construct(
        public AdminSectionContext $context,
        public array $sourceFields,
    ) {}

    /**
     * The section, or null when the feature is off, its provider cannot answer, the
     * section is unknown or not configured for it, or its model has no SEO fields.
     */
    public static function forSection(string $section): ?self
    {
        $configured = self::configuredSection($section);

        if ($configured === null || ! self::isAllowed($configured->context->config)
            || ! Features::hasFeature((string) config('eraCms.admin.seo_suggestion.setting'))
            || ! app(SeoSuggestionProvider::class)->isAvailable()) {
            return null;
        }

        return $configured;
    }

    /**
     * Whether the section offers the feature and the admin user holds one of its roles
     * (every role that reaches the section when it lists none); nothing else of the admin authorization changes.
     */
    public static function isAllowed(AdminSectionConfig $config): bool
    {
        $settings = $config->seoSuggestion();

        return $settings !== null && ($settings['roles'] === null || cmsUserHasRole($settings['roles']));
    }

    /** Resolve configured SEO fields without requiring an AI provider or enabling generation. */
    public static function configuredSection(string $section): ?self
    {
        $context = AdminSectionContext::forSection($section);
        $settings = $context?->config->seoSuggestion();

        if ($settings === null || ! method_exists($context->model(), 'getSeoAdminFields')) {
            return null;
        }

        return new self($context, $settings['fields']);
    }

    public function contentType(): string
    {
        return $this->context->config->title();
    }

    public function titleMaxLength(): int
    {
        return $this->seoFieldMax('seo_title');
    }

    public function descriptionMaxLength(): int
    {
        return $this->seoFieldMax('seo_description');
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function sources(array $values): SeoSuggestionSources
    {
        return SeoSuggestionSources::from($values, $this->sourceFields);
    }

    /**
     * @return array<int, string>
     */
    public function placeholderLocales(Model $record): array
    {
        if (! $record->exists) {
            return [];
        }

        return array_values(array_filter(
            array_keys(TranslatedField::locales()),
            fn (string $locale): bool => $this->sources($this->savedValues($record, $locale))->hasPlaceholderContent(),
        ));
    }

    /**
     * The props of the panel in the SEO section of the record's full form: for each
     * locale, the form field names of its sources and of its SEO fields.
     *
     * @return array{
     *     section: string,
     *     recordId: string|null,
     *     fields: array<string, array{sources: array<string, string>, seoTitle: string, seoDescription: string}>,
     *     titleMaxLength: int,
     *     descriptionMaxLength: int,
     *     maxAvoidedOptions: int,
     *     placeholderLocales: array<int, string>,
     *     guidelines: array{markdown: string, defaultTone: string, unfilled: bool, canEdit: bool, maxBytes: int, tones: array<string, string>}
     * }
     */
    public function panel(Model $record): array
    {
        $fields = [];

        foreach (array_keys(TranslatedField::locales()) as $locale) {
            $fields[$locale] = [
                'sources' => array_combine(
                    $this->sourceFields,
                    array_map(fn (string $field): string => TranslatedField::name($record, $field, $locale), $this->sourceFields),
                ),
                'seoTitle' => TranslatedField::name($record, 'seo_title', $locale),
                'seoDescription' => TranslatedField::name($record, 'seo_description', $locale),
            ];
        }

        return [
            'section' => $this->context->section,
            'recordId' => $record->exists ? (string) $record->getKey() : null,
            'fields' => $fields,
            'titleMaxLength' => $this->titleMaxLength(),
            'descriptionMaxLength' => $this->descriptionMaxLength(),
            'maxAvoidedOptions' => SeoSuggestionRequest::MAX_AVOIDED_OPTIONS,
            'placeholderLocales' => $this->placeholderLocales($record),
            'guidelines' => app(SeoGuidelines::class)->settings($this->context->section),
        ];
    }

    /**
     * Saved SEO progress and the next Missing/Incomplete record in admin list order.
     * Wraps at the end, excludes the current record, and counts Hidden in the total.
     * Only ordering travels from the list: the counter covers the whole Admin Section.
     *
     * @return array{complete: int, total: int, nextUrl: string|null}
     */
    public function nextToFix(string $locale, ?string $recordId, Request $request): array
    {
        $ordering = $request->only(['orderBy', 'orderType']);
        $query = new SearchService(model: $this->context->model(), section: $this->context->config)
            ->handle(new Request($ordering));
        $complete = 0;
        $total = 0;
        $first = null;
        $next = null;
        $afterCurrent = false;

        // The counter needs every status; lazy batches keep translations eager-loaded without retaining the section.
        foreach ($query->lazy() as $record) {
            $total++;
            $status = SeoLanguageStatus::forRecord($record, $locale);
            if ($status === SeoLanguageStatus::COMPLETE) {
                $complete++;
            }
            if ((string) $record->getKey() === $recordId) {
                $afterCurrent = true;

                continue;
            }
            if ($status !== SeoLanguageStatus::MISSING && $status !== SeoLanguageStatus::INCOMPLETE) {
                continue;
            }
            $first ??= $record->getKey();
            if ($afterCurrent) {
                $next ??= $record->getKey();
            }
        }

        $next ??= $first;

        return [
            'complete' => $complete,
            'total' => $total,
            'nextUrl' => $next === null ? null : route('admin_edit', [
                'section' => $this->context->section,
                'id' => $next,
                ...$ordering,
                'seo_locale' => $locale,
            ]).'#seo_tab',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function savedValues(Model $record, string $locale): array
    {
        $values = [];

        foreach ($this->sourceFields as $field) {
            $values[$field] = TranslatedField::value($record, $field, $locale);
        }

        return $values;
    }

    private function seoFieldMax(string $field): int
    {
        $model = $this->context->model();
        $max = method_exists($model, 'getSeoAdminFields') ? ($model->getSeoAdminFields()[$field]['max'] ?? 0) : 0;

        return is_numeric($max) ? (int) $max : 0;
    }
}
