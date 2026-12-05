<?php

namespace App\eraCms\Domain\Admin\TextRevision;

use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Domain\Admin\AdminSectionContext;
use App\eraCms\Tools\Ai\AiGenerationFailedException;
use App\eraCms\Tools\Ai\AiGenerator;
use App\eraCms\Tools\Features;
use App\eraCms\Translatable\TranslatedField;
use Illuminate\Support\Str;

/**
 * An Admin Section that offers Text Revision, resolved against its `text_revision` entry in
 * `config/eraCms/admin/list.php` and the global `config/eraCms/admin/text_revision.php`. The
 * fields it revises are the text ones (input, textarea or wysiwyg) among those the entry lists
 * under `fields`, one locale at a time. A wysiwyg keeps its markup: see TextRevisionMarkup.
 */
final readonly class TextRevisionSection
{
    private function __construct(public AdminSectionContext $context) {}

    /**
     * The section, or null when the Setting is off, the provider has no credentials, the section
     * is unknown or not configured for it, or the admin user holds none of the feature's roles.
     */
    public static function forSection(string $section): ?self
    {
        $context = AdminSectionContext::forSection($section);

        if ($context === null || ! self::isAllowed($context->config)
            || ! Features::hasFeature((string) config('eraCms.admin.text_revision.setting'))
            || ! app(AiGenerator::class)->hasCredentials(TextRevisionAgent::configuredProvider())) {
            return null;
        }

        return new self($context);
    }

    /**
     * Whether the section offers the feature and the admin user holds one of its roles; nothing else of the admin authorization changes.
     */
    public static function isAllowed(AdminSectionConfig $config): bool
    {
        $settings = $config->textRevision();

        return $settings !== null && cmsUserHasRole($settings['roles']);
    }

    /**
     * The props of the form's revision commands, or null when no field of the section can be revised.
     *
     * @return array{section: string, modes: list<string>, fields: array<string, array{maxLength: int, html: bool}>}|null
     */
    public function form(): ?array
    {
        $fields = array_map(fn (array $field): array => ['maxLength' => $field['maxLength'], 'html' => $field['html']], $this->fields());

        if ($fields === []) {
            return null;
        }

        return [
            'section' => $this->context->section,
            'modes' => array_map(fn (TextRevisionMode $mode): string => $mode->value, TextRevisionMode::cases()),
            'fields' => $fields,
        ];
    }

    /**
     * The form field to revise, with its locale, the longest text it takes (a wysiwyg counts its
     * text without the markup) and whether it is a wysiwyg, or null when the section does not revise it.
     *
     * @return array{name: string, locale: string, maxLength: int, html: bool}|null
     */
    public function field(string $formField): ?array
    {
        $field = $this->fields()[$formField] ?? null;

        return $field === null ? null : ['name' => $formField, ...$field];
    }

    /**
     * The characters of the text that count against the field's limit: the markup of a wysiwyg is left out.
     *
     * @param  array{name: string, locale: string, maxLength: int, html: bool}  $field  As resolved by field().
     */
    public function textLength(array $field, string $text): int
    {
        return mb_strlen($field['html'] ? TextRevisionMarkup::text($text) : $text);
    }

    /**
     * The proposal for the text of one form field, in the locale of the field. Nothing is saved.
     *
     * @param  array{name: string, locale: string, maxLength: int, html: bool}  $field  As resolved by field().
     *
     * @throws TextRevisionFailedException When the AI provider fails, or its proposal is empty, past the field's limit
     *                                     or, for a wysiwyg, without the links and images of the text.
     */
    public function revise(AiGenerator $ai, array $field, TextRevisionMode $mode, string $text): string
    {
        $formField = $field['name'];

        try {
            $answer = $ai->generateStructured(
                new TextRevisionAgent($this->context->section, $field['locale'], $mode, $field['html']),
                view('admin.text_revision.prompt', [
                    'text' => $text,
                    'html' => $field['html'],
                    'language' => config('app.locales.'.$field['locale'], $field['locale']),
                    'locale' => $field['locale'],
                    'maxLength' => $field['maxLength'],
                ])->render(),
            );
        } catch (AiGenerationFailedException $failure) {
            throw new TextRevisionFailedException($failure->getMessage(), $failure->context());
        }

        $proposal = $answer['text'] ?? null;
        $proposal = is_string($proposal) ? trim($proposal) : '';

        if ($field['html']) {
            $proposal = TextRevisionMarkup::restrict($text, $proposal);
        } else {
            // The prompt encodes the text so it cannot close its delimiter: the answer comes back encoded.
            $proposal = trim(htmlspecialchars_decode($proposal, ENT_NOQUOTES));
        }

        $length = $this->textLength($field, $proposal);

        if ($length === 0) {
            throw new TextRevisionFailedException('The answer has no text for ['.$formField.'].');
        }

        if ($length > $field['maxLength']) {
            throw new TextRevisionFailedException('The proposal for ['.$formField.'] is past its limit.');
        }

        return $proposal;
    }

    /**
     * The fields to revise by form field name: translated fields in every active locale,
     * the others in the default locale only.
     *
     * @return array<string, array{locale: string, maxLength: int, html: bool}>
     */
    private function fields(): array
    {
        $record = $this->context->model();
        $translated = $record->translatedAttributes ?? [];
        $listed = $this->context->config->textRevision()['fields'] ?? [];
        $fields = [];

        foreach ($record->getFieldSpec() as $name => $spec) {
            if (! in_array($name, $listed, true) || data_get($spec, 'hidden') || data_get($spec, 'readonly')
                || ! in_array(data_get($spec, 'type'), [FormInputType::STRING->value, FormInputType::TEXT->value], true)
                || ! (in_array($name, $record->getFillable(), true) || in_array($name, $translated, true))) {
                continue;
            }

            foreach (array_keys(TranslatedField::locales()) as $locale) {
                if ($locale === config('app.locale') || in_array($name, $translated, true)) {
                    $fields[TranslatedField::name($record, (string) $name, $locale)] = [
                        'locale' => $locale,
                        'maxLength' => $this->fieldMaxLength($spec),
                        'html' => str_contains((string) data_get($spec, 'cssClass', ''), 'wysiwyg'),
                    ];
                }
            }
        }

        return $fields;
    }

    /**
     * The `max` validation rule of the field, or the configured length of its type: an input
     * stores into a column as wide as `input_max_length`, a textarea takes `max_length`.
     *
     * @param  array<string, mixed>  $spec
     */
    private function fieldMaxLength(array $spec): int
    {
        $rules = data_get($spec, 'validation', []);
        $rules = is_string($rules) ? explode('|', $rules) : (array) $rules;

        foreach ($rules as $rule) {
            if (is_string($rule) && Str::startsWith($rule, 'max:')) {
                return (int) Str::after($rule, 'max:');
            }
        }

        return data_get($spec, 'type') === FormInputType::STRING->value
            ? (int) config('eraCms.admin.text_revision.input_max_length')
            : (int) config('eraCms.admin.text_revision.max_length');
    }
}
