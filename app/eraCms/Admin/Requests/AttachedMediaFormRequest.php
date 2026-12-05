<?php

namespace App\eraCms\Admin\Requests;

use App\Models\Media;

/**
 * Validates the media modal against the Media field spec: the path names the record's
 * section, not the model.
 */
class AttachedMediaFormRequest extends AdminCrudFormRequest
{
    public function getModelObject(): Media
    {
        return new Media;
    }
}
