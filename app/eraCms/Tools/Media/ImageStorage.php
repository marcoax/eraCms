<?php

namespace App\eraCms\Tools\Media;

use Illuminate\Support\Facades\Storage;

final readonly class ImageStorage
{
    public function __construct(
        public string $sourceDisk,
        public string $sourcePrefix,
        public string $cacheDisk,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            config('eraCms.image.source_disk', 'media'),
            config('eraCms.image.source_prefix', 'images'),
            config('eraCms.image.cache_disk', 'images_cache'),
        );
    }

    public function sourceExists(string $file, string $folder = ''): bool
    {
        return Storage::disk($this->sourceDisk)->exists($this->relativePath($this->sourcePrefix, $folder, $file));
    }

    public function sourcePath(string $file, string $folder = ''): string
    {
        return Storage::disk($this->sourceDisk)->path($this->relativePath($this->sourcePrefix, $folder, $file));
    }

    /**
     * Same-name replacements are distinguished by timestamp and byte size.
     * Preserving both metadata values remains an accepted collision risk.
     */
    public function sourceRevision(string $file, string $folder = ''): string
    {
        $disk = Storage::disk($this->sourceDisk);
        $path = $this->relativePath($this->sourcePrefix, $folder, $file);

        return $disk->lastModified($path).'-'.$disk->size($path);
    }

    public function variantExists(string $name, string $folder = ''): bool
    {
        return Storage::disk($this->cacheDisk)->exists($this->relativePath('', $folder, $name));
    }

    public function storeVariant(string $name, string $contents, string $folder = ''): void
    {
        Storage::disk($this->cacheDisk)->put($this->relativePath('', $folder, $name), $contents);
    }

    public function variantUrl(string $name, string $folder = ''): string
    {
        return Storage::disk($this->cacheDisk)->url($this->relativePath('', $folder, $name));
    }

    public function variantContents(string $name, string $folder = ''): string
    {
        return Storage::disk($this->cacheDisk)->get($this->relativePath('', $folder, $name));
    }

    /**
     * Exact match on the current key. Variants written before the source hash
     * existed are matched on their legacy prefix instead: that is the only
     * shape where two sources normalizing alike are indistinguishable on disk,
     * and an over-deleted variant regenerates on demand.
     */
    public function purgeVariants(string $src): void
    {
        $files = Storage::disk($this->cacheDisk)->allFiles();
        $prefix = ImageCacheKey::variantPrefix($src);
        $legacyPrefix = ImageCacheKey::legacyVariantPrefix($src);

        $variants = array_filter($files, fn ($file) => str_starts_with(basename($file), $prefix)
            || str_starts_with(basename($file), $legacyPrefix));

        Storage::disk($this->cacheDisk)->delete($variants);
    }

    private function relativePath(string $prefix, string $folder, string $file): string
    {
        return implode('/', array_filter([$prefix, $folder, $file]));
    }
}
