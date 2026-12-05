<?php

namespace App\eraCms\Domain\Project;

use App\eraCms\SeoTools\SeoPermalinkResolver;

trait ProjectPresenter
{
    use SeoPermalinkResolver;

    public function getThumbImage()
    {
        return era_image_url($this->image, config('eraCms.image.small'));
    }
}
