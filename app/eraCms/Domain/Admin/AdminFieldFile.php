<?php

namespace App\eraCms\Domain\Admin;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

final readonly class AdminFieldFile
{
    private function __construct(
        public string $contents,
        public string $mimeType,
        public string $fileName,
    ) {}

    public static function fromField(Model&HasFieldSpec $article, string $key): ?self
    {
        $fileName = $article->$key;

        if (! is_string($fileName) || $fileName === '') {
            return null;
        }

        $field = data_get($article->getFieldSpec(), $key, []);
        $storage = Storage::disk(data_get($field, 'disk', 'media'));
        $path = trim(data_get($field, 'folder', '').'/'.$fileName, '/');

        if (! $storage->exists($path)) {
            return null;
        }

        return new self(
            contents: (string) $storage->get($path),
            mimeType: (string) $storage->mimeType($path),
            fileName: $fileName,
        );
    }
}
