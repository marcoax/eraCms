<?php

namespace App\eraCms\Tools\ValueObject;

use App\eraCms\Admin\Dictionary\MediaDiskType;
use App\eraCms\Admin\Dictionary\MediaType;
use InvalidArgumentException;

class MediaDisk
{
    protected ?MediaDiskType $mediaDisk = null;

    public MediaType $mediaType;

    public function __construct(MediaType $mediaType)
    {
        $this->mediaType = $mediaType;
        $this->isValidEnumValue($this->mediaType);

    }

    private function isValidEnumValue($value): void
    {

        if (! in_array($value, MediaType::cases(), true)) {
            throw new InvalidArgumentException('Invalid enum value: '.$value);
        }
    }

    public static function getFromMediaType(MediaType $mediaType): MediaDiskType
    {
        $mediaDisk = new self($mediaType);

        return $mediaDisk->resolveDisk();
    }

    public function resolveDisk(): MediaDiskType
    {

        $this->mediaDisk = match ($this->mediaType) {
            MediaType::Doc => MediaDiskType::Doc,
            MediaType::Image => MediaDiskType::Image,
            MediaType::Video => MediaDiskType::Video,
            default => throw new \Exception('Unexpected match value'),
        };

        return $this->mediaDisk;
    }

    public static function fromString(string $mediaType): MediaDiskType
    {

        return match ($mediaType) {
            MediaType::Doc->value => self::getFromMediaType(MediaType::Doc),
            MediaType::Image->value => self::getFromMediaType(MediaType::Image),
            MediaType::Video->value => self::getFromMediaType(MediaType::Video),
            default => throw new \Exception('Unexpected match value'),
        };
    }

    public static function getRepositryfromString(string $mediaType): MediaDiskType
    {

        return match ($mediaType) {
            MediaType::Doc->value => self::getFromMediaType(MediaType::Doc),
            MediaType::Image->value => self::getFromMediaType(MediaType::Image),
            MediaType::Video->value => self::getFromMediaType(MediaType::Video),
            default => throw new \Exception('Unexpected match value'),
        };
    }

    public static function getRepositoryFromProperty(array $properties): string
    {

        $mediaType = data_get($properties, 'mediaType');
        $folder = data_get($properties, 'folder', '');

        $path = match ($mediaType) {
            MediaType::Doc->value => config('eraCms.admin.path.doc_repository'),
            MediaType::Image->value => config('eraCms.admin.path.img_repository'),
            MediaType::Video->value => config('eraCms.admin.path.video_repository'),
            default => throw new \Exception('Unexpected match value'),
        };

        return $path.$folder;
    }
}
