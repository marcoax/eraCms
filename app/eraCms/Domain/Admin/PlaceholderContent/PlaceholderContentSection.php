<?php

namespace App\eraCms\Domain\Admin\PlaceholderContent;

use App\eraCms\Admin\AdminFormFieldsProcessor;
use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Domain\Admin\AdminSectionContext;
use App\eraCms\Domain\Admin\PlaceholderContent\Contracts\PlaceholderContentProvider;
use App\eraCms\Domain\Admin\SeoSuggestion\SeoGuidelines;
use App\eraCms\Domain\Admin\SeoSuggestion\SeoSuggestionSources;
use App\eraCms\Tools\Features;
use App\eraCms\Translatable\TranslatedField;
use App\Models\AdminUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * An Admin Section that offers Placeholder Content, resolved against
 * its `placeholder_content` entry in `config/eraCms/admin/list.php` and the global
 * `config/eraCms/admin/placeholder_content.php`. The fields it fills are the
 * `required` text fields the section's field spec declares, the same flag the
 * admin validation reads, plus the optional ones the entry lists under `fields`;
 * relations and media are never filled.
 */
final readonly class PlaceholderContentSection
{
    private function __construct(public AdminSectionContext $context) {}

    /**
     * The section, or null when the Setting is off, the section is unknown or not
     * configured for it, or the admin user holds none of the feature's roles.
     */
    public static function forSection(string $section): ?self
    {
        $context = AdminSectionContext::forSection($section);

        if ($context === null || ! self::isAllowed($context->config)
            || ! Features::hasFeature((string) config('eraCms.admin.placeholder_content.setting'))) {
            return null;
        }

        return new self($context);
    }

    /**
     * Whether the section offers the feature and the admin user holds one of its roles; nothing else of the admin authorization changes.
     */
    public static function isAllowed(AdminSectionConfig $config): bool
    {
        $settings = $config->placeholderContent();

        return $settings !== null && cmsUserHasRole($settings['roles']);
    }

    /**
     * @return array{section: string, fields: list<string>, sizes: list<string>, defaultSize: string}|null
     */
    public function form(Model $record, PlaceholderContentProvider $provider): ?array
    {
        if (! $provider->isAvailable()) {
            return null;
        }

        $fields = [];

        foreach ($this->fieldsByLocale(PlaceholderContentSize::Small) as $locale => $localeFields) {
            foreach ($localeFields as $field) {
                $fields[] = TranslatedField::name($record, $field->name, $locale);
            }
        }

        return [
            'section' => $this->context->section,
            'fields' => $fields,
            ...$this->sizes(),
        ];
    }

    /**
     * @return array{quantities: list<int>, sizes: list<string>, defaultSize: string}|null
     */
    public function listDialog(): ?array
    {
        if (! $this->canCreate()) {
            return null;
        }

        return [
            'quantities' => array_values(array_map(intval(...), (array) config('eraCms.admin.placeholder_content.quantities', []))),
            ...$this->sizes(),
        ];
    }

    public function canCreate(): bool
    {
        $user = auth_user('admin');

        return $user instanceof AdminUser && ($user->action('create', $this->context->config) || $user->action('create-modal', $this->context->config));
    }

    /**
     * Placeholder Content for the fields left empty in `$values`, the current form
     * values by form field name; a filled field is never returned. The filled ones go
     * to the provider as plain text, each cut to `context_max_chars`, with the site's
     * activity, so an AI provider writes about the item being edited.
     *
     * @param  array<string, string|null>  $values
     * @return array<string, string> Form field name to value.
     *
     * @throws PlaceholderContentFailedException When the AI provider fails or its answer is unusable.
     */
    public function fill(PlaceholderContentProvider $provider, array $values, PlaceholderContentSize $size): array
    {
        $record = $this->context->model();
        $empty = [];
        $written = [];
        $maxChars = max(0, (int) config('eraCms.admin.placeholder_content.context_max_chars'));

        foreach ($this->fieldsByLocale($size) as $locale => $fields) {
            foreach ($fields as $field) {
                $value = $values[TranslatedField::name($record, $field->name, $locale)] ?? null;

                if (self::isEmpty($value)) {
                    $empty[$locale][] = $field;

                    continue;
                }

                $text = rtrim(mb_substr(SeoSuggestionSources::plainText((string) $value), 0, $maxChars));

                if ($text !== '') {
                    $written[$locale][$field->name] = $text;
                }
            }
        }

        return $empty === [] ? [] : $this->formValues($record, $provider->generate(new PlaceholderContentRequest(
            fields: $empty,
            section: $this->context->section,
            contentType: $this->context->config->title(),
            siteName: (string) config('eraCms.website.option.app.name'),
            written: $written,
            activity: app(SeoGuidelines::class)->activity(),
        )));
    }

    /**
     * Save one unpublished item through the admin write path, filled in every
     * locale, with a title no other item of the section uses in that locale. A
     * required field the form shows with a default (a date) gets that default.
     */
    public function createItem(LocalPlaceholderContentProvider $provider, PlaceholderContentSize $size): Model
    {
        $record = $this->context->model();
        $generated = $provider->generate(new PlaceholderContentRequest(
            $this->fieldsByLocale($size),
            fn (string $field, string $locale, string $value): bool => $this->isTaken($record, $field, $locale, $value),
        ));

        $input = [];

        foreach ($record->getFieldSpec() as $name => $spec) {
            if (data_get($spec, 'required') && filled(data_get($spec, 'default_value')) && in_array($name, $record->getFillable(), true)) {
                $input[$name] = data_get($spec, 'default_value');
            }
        }

        $input = [...$input, ...$this->emptySlugs($record), ...$this->formValues($record, $generated)];

        if (in_array('is_active', $record->getFillable(), true)) {
            $input['is_active'] = 0;
        }

        new AdminFormFieldsProcessor(Request::create('/', 'POST', $input))->requestFieldHandler($record);

        return $record;
    }

    /**
     * The fields to fill in each active locale: translated fields in all of them,
     * the others in the default locale only.
     *
     * @return array<string, list<PlaceholderContentField>>
     */
    private function fieldsByLocale(PlaceholderContentSize $size): array
    {
        $record = $this->context->model();
        $translated = $record->translatedAttributes ?? [];
        $smallFields = (array) config('eraCms.admin.placeholder_content.small_fields', []);
        $optional = $this->context->config->placeholderContent()['fields'] ?? [];
        $fields = [];

        foreach ($record->getFieldSpec() as $name => $spec) {
            $type = data_get($spec, 'type');

            if (! (data_get($spec, 'required') || in_array($name, $optional, true)) || data_get($spec, 'hidden') || data_get($spec, 'readonly')
                || ! in_array($type, [FormInputType::STRING->value, FormInputType::TEXT->value], true)
                || ! (in_array($name, $record->getFillable(), true) || in_array($name, $translated, true))) {
                continue;
            }

            $fields[$name] = new PlaceholderContentField(
                name: (string) $name,
                isLong: $type === FormInputType::TEXT->value,
                isHtml: str_contains((string) data_get($spec, 'cssClass', ''), 'wysiwyg'),
                maxLength: $this->maxLength($spec),
                size: in_array($name, $smallFields, true) ? PlaceholderContentSize::Small : $size,
            );
        }

        $byLocale = [];

        foreach (array_keys(TranslatedField::locales()) as $locale) {
            $localeFields = $locale === config('app.locale')
                ? array_values($fields)
                : array_values(array_filter($fields, fn (PlaceholderContentField $field): bool => in_array($field->name, $translated, true)));

            if ($localeFields !== []) {
                $byLocale[$locale] = $localeFields;
            }
        }

        return $byLocale;
    }

    /**
     * @param  array<string, array<string, string>>  $generated
     * @return array<string, string>
     */
    private function formValues(Model $record, array $generated): array
    {
        $values = [];

        foreach ($generated as $locale => $fields) {
            foreach ($fields as $field => $value) {
                $values[TranslatedField::name($record, $field, $locale)] = $value;
            }
        }

        return $values;
    }

    /**
     * @return array<string, string>
     */
    private function emptySlugs(Model $record): array
    {
        $slugs = [];
        $sluggable = isset($record->sluggable) && is_array($record->sluggable) ? $record->sluggable : [];

        foreach ($sluggable as $slugField => $slugSpec) {
            if (! data_get($slugSpec, 'translatable', false)) {
                continue;
            }

            foreach (array_keys(TranslatedField::locales()) as $locale) {
                $slugs[TranslatedField::name($record, (string) $slugField, $locale)] = '';
            }
        }

        return $slugs;
    }

    private function isTaken(Model $record, string $field, string $locale, string $value): bool
    {
        if ($field !== (string) data_get($record, 'sluggable.slug.field', 'title')) {
            return false;
        }

        if (in_array($field, $record->translatedAttributes ?? [], true) && method_exists($record, 'translations')) {
            return $record->translations()->getRelated()->newQuery()->where('locale', $locale)->where($field, $value)->exists();
        }

        return $record->newQuery()->where($field, $value)->exists();
    }

    /**
     * The configured length of a short field, lowered to its `max` validation rule when that is shorter.
     *
     * @param  array<string, mixed>  $spec
     */
    private function maxLength(array $spec): int
    {
        $configured = (int) config('eraCms.admin.placeholder_content.short_max_length');
        $rules = data_get($spec, 'validation', []);
        $rules = is_string($rules) ? explode('|', $rules) : (array) $rules;

        foreach ($rules as $rule) {
            if (is_string($rule) && Str::startsWith($rule, 'max:')) {
                return min($configured, (int) Str::after($rule, 'max:'));
            }
        }

        return $configured;
    }

    /**
     * @return array{sizes: list<string>, defaultSize: string}
     */
    private function sizes(): array
    {
        return [
            'sizes' => array_map(fn (PlaceholderContentSize $size): string => $size->value, PlaceholderContentSize::cases()),
            'defaultSize' => (string) config('eraCms.admin.placeholder_content.default_size'),
        ];
    }

    private static function isEmpty(?string $value): bool
    {
        return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) === '';
    }
}
