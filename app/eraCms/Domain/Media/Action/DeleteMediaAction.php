<?php

namespace App\eraCms\Domain\Media\Action;

use App\Models\Media;

class DeleteMediaAction
{
    private Media $media;

    public function __construct(Media $media)
    {
        $this->media = $media;
    }

    public function execute()
    {
        if ($this->media->canBeDeleted()) {
            $this->media->delete();

            return (new DeleteMediaFromDisk($this->media))->execute();
        }
    }
}
