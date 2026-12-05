<?php

namespace App\eraCms\Tools\Media;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Mime\MimeTypes;

/**
 * Writes an image posted as a data URI, as the cropper does, to a disk.
 *
 * Nothing here crops: the image arrives already cut by the client, so the module only has to
 * distrust it. The declared type, the decoded content, the size and the dimensions are all
 * checked against the media upload constraints before anything reaches the disk.
 */
final class CroppedImageUpload
{
    /**
     * @param  Collection<string, mixed>  $cropperConfig  the section's cropper configuration, which may force the stored extension
     * @return array{basename: string, fullName: string, extension: string, fullPath: string, mimeType: string, mediaType: string, size: int, disk: string}
     *
     * @throws InvalidMediaDataException
     */
    public function store(string $data, string $fileName, Collection $cropperConfig, string $disk, string $folder): array
    {
        [$extension, $content] = $this->decode($data);

        $extension = $cropperConfig->get('extension') ?: $extension;

        $storage = Storage::disk($disk);
        $pathinfo = pathinfo($fileName);
        $newFileName = Str::slug($pathinfo['filename']).'.'.$extension;

        while ($storage->exists($folder.'/'.$newFileName)) {
            $newFileName = Str::slug(rand(10000, 99999).'_'.$pathinfo['filename']).'.'.$extension;
        }

        $storage->put($folder.'/'.$newFileName, $content);

        return [
            'basename' => pathinfo($newFileName, PATHINFO_BASENAME),
            'fullName' => $newFileName,
            'extension' => pathinfo($newFileName, PATHINFO_EXTENSION),
            'fullPath' => $folder,
            'mimeType' => '',
            'mediaType' => 'images',
            'size' => $storage->size($folder.'/'.$newFileName),
            'disk' => $disk,
        ];
    }

    /**
     * @return array{0: string, 1: string} the declared extension and the decoded image, once they agree
     *
     * @throws InvalidMediaDataException
     */
    private function decode(string $data): array
    {
        if (! preg_match('/^data:image\/(\w+);base64,/', $data, $matches)) {
            throw new InvalidMediaDataException('did not match data URI with image data');
        }

        $extension = strtolower($matches[1]);
        $policy = MediaUploadConstraints::images();

        if (! in_array($extension, $policy->extensions(), true)) {
            throw new InvalidMediaDataException('Invalid image type.');
        }

        $decoded = base64_decode(substr($data, strpos($data, ',') + 1), true);

        if ($decoded === false) {
            throw new InvalidMediaDataException('base64_decode failed');
        }

        if (strlen($decoded) > $policy->maxKilobytes() * 1024) {
            throw new InvalidMediaDataException('Image size exceeds the configured limit.');
        }

        $imageInfo = getimagesizefromstring($decoded);

        if ($imageInfo === false) {
            throw new InvalidMediaDataException('Invalid image content.');
        }

        if (! in_array($imageInfo['mime'], MimeTypes::getDefault()->getMimeTypes($extension), true)) {
            throw new InvalidMediaDataException('Data URI image type does not match its content.');
        }

        $maxDimension = $policy->maxDimension();

        if ($maxDimension !== null && ($imageInfo[0] > $maxDimension || $imageInfo[1] > $maxDimension)) {
            throw new InvalidMediaDataException('Image dimensions exceed the configured limit.');
        }

        return [$extension, $decoded];
    }
}
