<?php

namespace App\eraCms\Api\Admin\V1;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Admin\Dictionary\MediaType;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Resources\MediaResource;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;
use Illuminate\Support\Collection;

/** @property Model&HasFieldSpec $resource */
class SectionResource extends JsonApiResource
{
    private ?ReadableFields $readable = null;

    /** @var Collection<string, array<string, mixed>>|null */
    private ?Collection $fields = null;

    private ?string $section = null;

    public static function inSection(Model $model, string $section): self
    {
        $resource = new self($model);
        $resource->section = $section;

        return $resource;
    }

    public function toType(Request $request): string
    {
        return $this->section ?? $request->route('section');
    }

    /** @return array<string, mixed> */
    public function toAttributes(Request $request): array
    {
        $model = $this->resource;
        $attributes = [];
        $hidden = $model->getHidden();
        $normalizers = config('eraCms.api.fields.normalizers');

        foreach ($this->fields($request) as $key => $field) {
            $type = $field['type'] ?? '';

            // Relations are served as relationships (R11, R12): their keys never stay as attributes.
            if ($this->readable($request)->relationName($key, $field) !== null) {
                continue;
            }

            // Cover Image and image column: the R37 pair, never the foreign key or the stored path.
            if ($type === FormInputType::FILEMANAGER->value
                || ($type === FormInputType::MEDIA->value && ($field['mediaType'] ?? null) === MediaType::Image->value)) {
                if (method_exists($model, 'getImageUrl') && method_exists($model, 'thumbnailUrl')) {
                    $attributes['image'] = $model->getImageUrl();
                    $attributes['thumbnail'] = $model->thumbnailUrl();
                }

                continue;
            }

            if ($type === FormInputType::FILEUPLOAD->value
                || ($type === FormInputType::MEDIA->value && ($field['mediaType'] ?? null) === MediaType::Doc->value)) {
                if (method_exists($model, 'uploadedFileUrl')) {
                    $attributes[$key] = $model->uploadedFileUrl($key, $field);
                }

                continue;
            }

            if ($type === FormInputType::MEDIA->value) {
                continue;
            }

            if (in_array($key, $hidden, true)) {
                continue;
            }

            $value = $model->getAttribute($key);
            if ($key === 'is_active') {
                $attributes[$key] = (bool) $value;

                continue;
            }

            if (method_exists($model, 'translate') && in_array($key, $model->translatedAttributes ?? [], true)) {
                $translation = $model->translate(app()->getLocale(), false);
                if ($translation === null) {
                    $attributes[$key] = null;

                    continue;
                }

                $value = $translation->getAttribute($key);
            }

            $attributes[$key] = isset($normalizers[$type]) ? $normalizers[$type]($value) : $value;
        }

        if ($model->usesTimestamps()) {
            foreach ([$model->getCreatedAtColumn(), $model->getUpdatedAtColumn()] as $key) {
                if ($key !== null && $this->readable($request)->isReadable($key)) {
                    $attributes[$key] = FieldNormalizer::timestamp($model->getAttribute($key));
                }
            }
        }

        return $attributes;
    }

    /**
     * The relationships this record serves to the operator, by Eloquent method name
     * (R11). The framework keeps only those named by `?include=` (R13); the
     * controller eager loads the same set (R38).
     *
     * @return array<string, Closure|class-string<JsonApiResource>>
     */
    public function toRelationships(Request $request): array
    {
        $relationships = [];

        foreach ($this->fields($request) as $key => $field) {
            $relation = $this->readable($request)->relationName($key, $field);
            if ($relation !== null) {
                $labelKey = $field['label_key'] ?? 'title';
                $relationships[$relation] = static fn (Model $model) => SectionRelationResource::labelledBy($model->getRelation($relation), $labelKey);
            } elseif (($field['type'] ?? '') === FormInputType::FILEMANAGER->value && method_exists($this->resource, 'imageMedia')) {
                $relationships['imageMedia'] = MediaResource::class;
            }
        }

        return $relationships;
    }

    /**
     * The fieldspec entries the operator may read on this record (`ReadableFields`),
     * computed once per record, minus the primary key and `type`, which
     * JSON:API serves as the resource identifier.
     *
     * @return Collection<string, array<string, mixed>>
     */
    private function fields(Request $request): Collection
    {
        $model = $this->resource;

        return $this->fields ??= $this->readable($request)->all()->reject(
            fn (array $field, string $key): bool => in_array($key, [$model->getKeyName(), 'id', 'type'], true)
        );
    }

    private function readable(Request $request): ReadableFields
    {
        return $this->readable ??= new ReadableFields(
            $this->resource,
            AdminSectionConfig::forSection($this->toType($request))?->apiHidden() ?? [],
        );
    }
}
