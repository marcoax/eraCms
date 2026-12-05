<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use App\eraCms\Admin\Helpers\AdminFormRelation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\View\View;

class RelationImageComponent extends AdminFormBaseComponent
{
    use AdminFormRelation;

    public function render(string $key, mixed $value): View
    {
        $items = $this->getRelation();
        $foreignKey = $this->property['foreign_key'] ?? 'id';
        $imageField = $this->property['image_field'] ?? 'image';
        $models = getModelFromString($this->property['model'])
            ->newQuery()
            ->whereIn($foreignKey, $items->pluck($foreignKey))
            ->get()
            ->keyBy($foreignKey);

        $images = $items->map(function (Model $item) use ($foreignKey, $imageField, $models, $value): array {
            $identifier = $item->{$foreignKey};
            $model = $models->get($identifier);

            return [
                'id' => $identifier,
                'title' => $item->getAttribute('title'),
                'url' => era_image_url($model->getAttribute($imageField), config('eraCms.image.admin')),
                'active' => $identifier == $value,
            ];
        });

        [$selected, $unselected] = $images->partition(fn (array $image): bool => $image['active']);

        return view('admin.inputs.relation_image', [
            'key' => $key,
            'selected' => $value,
            'images' => $selected->concat($unselected),
            'group' => $this->groupAttributes(),
        ]);
    }
}
