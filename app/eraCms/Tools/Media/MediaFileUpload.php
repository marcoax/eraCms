<?php

namespace App\eraCms\Tools\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Writes a multipart upload to a disk, under a name no file on that disk holds yet.
 *
 * The caller decides whether there is a file to store at all: an absent upload is not a
 * failure, it is the form being saved without touching the field, and it never reaches here.
 */
final class MediaFileUpload
{
    /**
     * @return array{basename: string, fullName: string, extension: string, fullPath: string, mimeType: string, mediaType: string, size: int, disk: string}
     *
     * @throws InvalidMediaDataException when the upload did not complete
     */
    public function store(UploadedFile $file, string $disk = '', string $folder = ''): array
    {
        if (! $file->isValid()) {
            throw new InvalidMediaDataException('The uploaded file did not complete.');
        }

        $mediaType = $this->mediaType($file);
        $destinationDisk = $disk ?: 'media';
        $destinationPath = $folder;

        if ($destinationDisk === 'media' && ! $destinationPath) {
            $destinationPath = $mediaType;
        }

        $fileName = $this->fileName($file, $destinationDisk, $destinationPath);

        $file->storeAs($destinationPath, $fileName, $destinationDisk);

        return [
            'basename' => $this->baseName($file),
            'fullName' => $fileName,
            'extension' => $file->extension(),
            'fullPath' => $destinationPath,
            'mimeType' => $file->getMimeType(),
            'mediaType' => $mediaType,
            'size' => $file->getSize(),
            'disk' => $destinationDisk,
        ];
    }

    private function fileName(UploadedFile $file, string $disk, string $path): string
    {
        $baseName = $this->baseName($file);
        $extension = $file->extension();
        $fileName = Str::slug($baseName).'.'.$extension;

        while (Storage::disk($disk)->exists($path.'/'.$fileName)) {
            $fileName = Str::slug(rand(10000, 99999).'_'.$baseName).'.'.$extension;
        }

        return $fileName;
    }

    /**
     * The posted name without its extension. The stored extension comes from the content instead.
     */
    private function baseName(UploadedFile $file): string
    {
        return basename($file->getClientOriginalName(), '.'.$file->getClientOriginalExtension());
    }

    private function mediaType(UploadedFile $file): string
    {
        return is_image($file->getMimeType()) ? 'images' : 'docs';
    }
}
