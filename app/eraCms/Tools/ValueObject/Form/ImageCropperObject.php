<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Tools\ValueObject\DataCropper;

class ImageCropperObject extends MediaUploadObject implements FormObjectContract
{
    public $cropper;

    public array $config;

    /** A cropper keeps its hint next to the label, so its dropzone texts leave it out. */
    public function cropper(DataCropper $cropper): ImageCropperObject
    {

        $this->cropper = $cropper;
        $this->config = DataCropper::clientConfig((array) $cropper);
        $this->disk = '';
        $this->folder = '';
        $this->validation = [];
        $this->uploadTexts['hint'] = '';

        return $this;
    }
}
