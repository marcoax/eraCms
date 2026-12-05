<?php

namespace App\eraCms\Admin\Helpers;

use AllowDynamicProperties;
use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Tools\ValueObject\MediaDisk;

#[AllowDynamicProperties] class AdminModalDataMapper
{
    use AdminFormRelation;

    public $property;

    public function __construct(protected $model)
    {
        $this->fieldspec = $this->model->getFieldSpec();
    }

    public function mapper()
    {
        foreach ($this->fieldspec as $key => $property) {
            if ($property['type'] == 'relation') {
                $this->fieldspec[$key]['options'] = $this->getRelationData($property, $key);
            }
            if ($property['type'] == FormInputType::SELECT->value && is_array(data_get($property, 'select_data'))) {
                $this->fieldspec[$key]['options'] = array_map(
                    fn (mixed $id, mixed $title): array => ['id' => $id, 'title' => $title],
                    array_keys($property['select_data']),
                    $property['select_data']
                );
            }
            if ($property['type'] == FormInputType::FILEUPLOAD->value) {
                $this->fieldspec[$key]['media_url'] = era_media_url(MediaDisk::getRepositoryFromProperty($property));
            }
            $this->fieldspec[$key]['translatable'] = $this->isTranslatableField($key);
        }

        return $this->fieldspec;
    }

    protected function isTranslatableField($key): bool
    {
        if (property_exists($this->model, 'translatedAttributes') && in_array($key, $this->model->translatedAttributes)) {
            return true;
        }

        return false;
    }

    protected function getRelationData($property, $key)
    {
        $this->property = $property;

        return $this->getRelation()->map(function ($item) use ($property) {
            $a = data_get($property, 'foreign_key', 'id');
            $b = data_get($property, 'label_key', 'name');

            return (data_get($property, 'multiple'))
                ? ['value' => $item->$a, 'label' => $item->$b, 'id' => $item->$a, 'title' => $item->$b]
                : ['id' => $item->$a, 'title' => $item->$b];
        })->toArray();
    }
}
