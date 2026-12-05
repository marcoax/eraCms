<?php

namespace App\View\Components\Website\Media;

use Illuminate\Support\Collection;

class Thumbnail extends BaseMediaComponent
{
    public function __construct(public $item, public ?int $category = 2, public int $limit = 0) {}

    public function getThumbnailGallery(): Collection
    {
        return $this->gallery($this->limit);
    }

    public function shouldShowThumbnailGallery(): bool
    {
        return $this->shouldShowGallery();
    }

    public function getThumbnailConfig(): array
    {
        return [
            'width' => 600,
            'height' => 400,
            'quality' => 70,
            'grid_cols_mobile' => 1,
            'grid_cols_tablet' => 2,
            'grid_cols_desktop' => 4,
        ];
    }

    public function getOptimizedImageUrl(string $fileName, array $config = []): string
    {
        $defaultConfig = $this->getThumbnailConfig();
        $imageConfig = array_merge([
            'w' => $defaultConfig['width'],
            'h' => $defaultConfig['height'],
            'q' => $defaultConfig['quality'],
        ], $config);

        return era_image_url($fileName, $imageConfig);
    }

    public function render()
    {
        return view('components.website.media.thumbnail');
    }
}
