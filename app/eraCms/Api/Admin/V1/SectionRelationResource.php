<?php

namespace App\eraCms\Api\Admin\V1;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\AnonymousResourceCollection;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;
use Illuminate\Support\Str;
use WeakMap;

/**
 * Included resource of a section relation: a leaf typed after the related
 * model, carrying only the label the admin select shows (R14, R15). It is not the
 * resource of the related section: the model may have none, or more than one.
 *
 * The framework rebuilds an included resource from its class name alone, so the
 * label key declared by the parent's field travels with the related model instance.
 *
 * @property Model $resource
 */
class SectionRelationResource extends JsonApiResource
{
    /** @var WeakMap<Model, string>|null */
    private static ?WeakMap $labelKeys = null;

    /**
     * Wraps a loaded relation for the relationship resolver, remembering on each
     * related model which attribute is its label (the field's `label_key`).
     *
     * @param  Collection<int, Model>|Model|null  $related
     */
    public static function labelledBy(Collection|Model|null $related, string $labelKey): self|AnonymousResourceCollection
    {
        self::$labelKeys ??= new WeakMap;

        foreach ($related instanceof Model ? [$related] : ($related ?? []) as $model) {
            self::$labelKeys[$model] = $labelKey;
        }

        return $related instanceof Collection ? self::collection($related) : new self($related);
    }

    public function toType(Request $request): string
    {
        return Str::plural(Str::snake(class_basename($this->resource)));
    }

    /**
     * The label is null when the related model would not serialize that attribute
     * itself (`$hidden`, or outside a declared `$visible`): a `label_key` never
     * widens what the model exposes.
     *
     * @return array{label: mixed}
     */
    public function toAttributes(Request $request): array
    {
        $labelKey = self::$labelKeys[$this->resource] ?? null;
        $visible = $this->resource->getVisible();
        $exposed = $labelKey !== null
            && ! in_array($labelKey, $this->resource->getHidden(), true)
            && ($visible === [] || in_array($labelKey, $visible, true));

        return ['label' => $exposed ? $this->resource->getAttribute($labelKey) : null];
    }
}
