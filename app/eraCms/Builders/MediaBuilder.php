<?php

namespace App\eraCms\Builders;

use App\Models\Media;

/**
 * @extends EraCmsBuilder<Media>
 */
class MediaBuilder extends EraCmsBuilder
{
    public function library(): MediaBuilder
    {
        return $this->whereNull('model_type');
    }

    public function Images(): MediaBuilder
    {
        return $this->where('collection_name', 'images');
    }

    public function Documents(): MediaBuilder
    {
        return $this->where('collection_name', 'docs');
    }
}
