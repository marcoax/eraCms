<?php

namespace App\eraCms\Domain\Media;

use App\Models\Media;
use Illuminate\Support\Str;

trait ImagePresenter
{
    public function getMediaFolder(): string
    {
        $mediaFolder = $this->getAttribute('mediaFolder');

        if (is_string($mediaFolder) && $mediaFolder !== '') {
            return $mediaFolder;
        }

        return Str::of(class_basename($this))->lower()->plural()->toString();
    }

    /**
     * The list preview (R37). Same source resolution as getImageUrl(), fixed
     * preset: the contract promises a small preview, not a size.
     */
    public function thumbnailUrl(): ?string
    {
        return $this->getImageUrl(config('eraCms.image.thumbnail'));
    }

    /**
     * The image as the public contract serves it (R37), whichever storage the
     * model uses: the `imageMedia` relation lives at the root of the media
     * repository, the legacy `image` column under the model's own folder.
     * Returns null without an image; the placeholder is opt-in because the API
     * must never serve a default picture as if it were the record's own.
     *
     * @param  array<string, mixed>  $preset
     */
    public function getImageUrl(array $preset = [], bool $placeholder = false): ?string
    {
        if ($file = $this->imageMediaFileName()) {
            return era_image_url($file, $preset);
        }

        if ($file = $this->getAttribute('image')) {
            return era_image_url($file, $preset, $this->getMediaFolder());
        }

        return $placeholder ? era_image_url(null, $preset) : null;
    }

    private function imageMediaFileName(): ?string
    {
        if (! method_exists($this, 'imageMedia')) {
            return null;
        }

        $imageMedia = $this->getRelationValue('imageMedia');

        return $imageMedia instanceof Media ? $imageMedia->file_name : null;
    }
}
