<?php

namespace App\eraCms\Tools\Media;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

final readonly class ImageGenerator
{
    public function __construct(
        private ImageStorage $storage,
        private ImageTransformer $transformer,
        private int $sourceSizeLimit,
    ) {}

    public function url(string $src, ImageVariantRequest $request, string $folder = ''): string
    {
        $name = $this->prepareImage($src, $request, $folder);

        return $this->storage->variantUrl($name, $folder);
    }

    public function dataUri(string $src, ImageVariantRequest $request, string $folder = ''): string
    {
        $name = $this->prepareImage($src, $request, $folder);

        return 'data:image/'.$request->format.';base64,'.base64_encode($this->storage->variantContents($name, $folder));
    }

    private function prepareImage(string $src, ImageVariantRequest $request, string $folder = ''): string
    {
        $name = ImageCacheKey::v2($src, $request, $this->sourceRevision($src, $folder));

        if ($this->storage->variantExists($name, $folder)) {
            return $name;
        }

        $generate = function () use ($src, $request, $folder, $name): void {
            // re-check: a concurrent request may have generated it while we waited
            if ($this->storage->variantExists($name, $folder)) {
                return;
            }

            $path = $this->resolveSourcePath($src, $folder);
            $contents = $this->transformer->transform($path, $request);
            $this->storage->storeVariant($name, $contents, $folder);
        };

        try {
            Cache::lock(self::lockKey($name, $folder), 10)->block(10, $generate);
        } catch (LockTimeoutException) {
            // degrade gracefully: duplicated work beats a failed page render
            $generate();
        }

        return $name;
    }

    private static function lockKey(string $name, string $folder): string
    {
        return 'image-variant:'.($folder !== '' ? $folder.'/' : '').$name;
    }

    private function sourceRevision(string $src, string $folder): string
    {
        if ($src !== '' && $this->storage->sourceExists($src, $folder)) {
            return $this->storage->sourceRevision($src, $folder);
        }

        return $this->storage->sourceExists('placeholder.png')
            ? $this->storage->sourceRevision('placeholder.png')
            : '0-0';
    }

    private function resolveSourcePath(string $src, string $folder): string
    {
        if ($src !== '' && $this->storage->sourceExists($src, $folder)) {
            $path = $this->storage->sourcePath($src, $folder);
            [$width, $height] = @getimagesize($path) ?: [PHP_INT_MAX, PHP_INT_MAX];
            if ($width <= $this->sourceSizeLimit && $height <= $this->sourceSizeLimit) {
                return $path;
            }
        }

        return $this->storage->sourcePath('placeholder.png');
    }
}
