<?php

namespace App\eraCms\Tools\Media;

use Intervention\Image\Alignment;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;

final class InterventionImageTransformer implements ImageTransformer
{
    public function transform(string $sourcePath, ImageVariantRequest $request): string
    {
        $image = ImageManager::usingDriver(Driver::class)->decodePath($sourcePath);

        if ($request->width !== null || $request->height !== null) {
            $image = $this->resample($image, $request);
        }

        if ($request->filters !== []) {
            $image = $this->applyFilters($image, $request->filters);
        }

        $image = $this->applyColors($image, $request);

        return (string) $image->encodeUsingFormat(Format::create($request->format), quality: $request->quality);
    }

    private function resample(ImageInterface $image, ImageVariantRequest $request): ImageInterface
    {
        $originalRatio = $image->width() / $image->height();
        $width = $request->width;
        $height = $request->height;

        $ratio = ($width && $height) ? $width / $height : $originalRatio;
        $height ??= (int) round($width / $ratio);
        $width ??= (int) round($height * $ratio);

        switch ($request->fit) {
            case ImageFit::Fill:
                $image->resize($width, $height);
                break;
            case ImageFit::Best:
                if ($originalRatio >= $ratio) {
                    $image->scale(width: $width);
                } else {
                    $image->scale(height: $height);
                }
                break;
            case ImageFit::Contain:
                if ($originalRatio >= $ratio) {
                    $image->scale(width: $width);
                } else {
                    $image->scale(height: $height);
                }
                $image->resizeCanvas(
                    $width,
                    $height,
                    in_array($request->format, ['png', 'gif']) ? 'rgba(0,0,0,0)' : $request->matte,
                    Alignment::create($request->position),
                );
                break;
            case ImageFit::Cover:
                $image->cover($width, $height, Alignment::create($request->position));
                break;
        }

        return $image;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(ImageInterface $image, array $filters): ImageInterface
    {
        foreach ($filters as $filter => $strength) {
            switch ($filter) {
                case 'blur':
                    $image->blur($strength);
                    break;
                case 'brightness':
                    $image->brightness($strength);
                    break;
                case 'colorize':
                    $image->colorize($strength[0], $strength[1], $strength[2]);
                    break;
                case 'contrast':
                    $image->contrast($strength);
                    break;
                case 'gamma':
                    $image->gamma($strength);
                    break;
                case 'greyscale':
                    $image->grayscale();
                    break;
                case 'invert':
                    $image->invert();
                    break;
                case 'opacity':
                    $image = ImageManager::usingDriver(Driver::class)
                        ->createImage($image->width(), $image->height())
                        ->insert($image, transparency: $strength / 100);
                    break;
                case 'pixelate':
                    $image->pixelate($strength);
                    break;
                case 'sharpen':
                    $image->sharpen($strength);
                    break;
            }
        }

        return $image;
    }

    private function applyColors(ImageInterface $image, ImageVariantRequest $request): ImageInterface
    {
        switch ($request->format) {
            case 'gif':
                $image->reduceColors(256, 'rgba(0,0,0,0)');
                break;
            case 'bmp':
                $image->reduceColors(256, $request->matte);
                break;
            default:
                $image->setBackgroundColor($request->matte);
                break;
        }

        return $image;
    }
}
