<?php

namespace App\eraCms\Admin\FormProcessing;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Helpers\AdminRelationOptions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

final class AdminFormWriteContext
{
    /**
     * @param  Collection<string,mixed>  $fieldSpecs
     * @param  array<string,string>  $locales
     */
    public function __construct(
        public readonly Request $request,
        public readonly Model&HasFieldSpec $model,
        public readonly Collection $fieldSpecs,
        public readonly array $locales,
        public readonly string $defaultLocale,
    ) {}

    public static function for(Request $request, Model&HasFieldSpec $model): self
    {
        return new self(
            request: $request,
            model: $model,
            fieldSpecs: collect($model->getFieldSpec()),
            locales: config('app.locales'),
            defaultLocale: config('app.locale'),
        );
    }

    /**
     * @return array<int,string>
     */
    public function localeCodes(): array
    {
        return array_map(strval(...), array_keys($this->locales));
    }

    public function localizedField(string $field, string $locale): string
    {
        return $locale === $this->defaultLocale ? $field : $field.'_'.$locale;
    }

    /**
     * The attribute and locale a submitted key writes, the inverse of localizedField():
     * `title_it` is the `it` copy of a translated `title` and the bare `title` its default
     * locale copy. Any other key is an attribute of the model itself, with no locale. In an
     * admin request the default locale is the admin's own: SetLocaleAdmin sets `app.locale`.
     *
     * @return array{attribute: string, locale: string|null}
     */
    public function resolveSubmittedKey(string $key): array
    {
        foreach ($this->localeCodes() as $locale) {
            foreach ($this->model->translatedAttributes ?? [] as $attribute) {
                if ($this->localizedField($attribute, $locale) === $key) {
                    return ['attribute' => $attribute, 'locale' => $locale];
                }
            }
        }

        return ['attribute' => $key, 'locale' => null];
    }

    public function input(string $field, ?string $locale = null): mixed
    {
        return $this->request->input($locale === null ? $field : $this->localizedField($field, $locale));
    }

    /**
     * Whether the request carries the field: an absent field leaves the stored value
     * as it is, a field submitted empty clears it.
     */
    public function isSubmitted(string $field, ?string $locale = null): bool
    {
        return $this->request->has($locale === null ? $field : $this->localizedField($field, $locale));
    }

    /**
     * @return array<string,mixed>|null
     */
    public function fieldSpec(string $field): ?array
    {
        return $this->fieldSpecs->get($field);
    }

    public function fieldType(string $field): ?string
    {
        return data_get($this->fieldSpec($field), 'type');
    }

    /**
     * @return array<string,mixed>
     */
    public function multipleRelations(): array
    {
        return $this->fieldSpecs
            ->whereIn('type', ['relation_checkboxes', 'relation'])
            ->where('multiple', 1)
            ->all();
    }

    /**
     * @return array<int,string>
     */
    public function relationOptionKeys(string $field): array
    {
        return new AdminRelationOptions($this->fieldSpec($field) ?? [])->keys();
    }

    public function isTranslatedAttribute(string $field): bool
    {
        return isset($this->model->translatedAttributes)
            && in_array($field, $this->model->translatedAttributes, true);
    }

    /**
     * @return array<string,mixed>
     */
    public function sluggableSpecs(): array
    {
        return isset($this->model->sluggable) && is_array($this->model->sluggable)
            ? $this->model->sluggable
            : [];
    }
}
