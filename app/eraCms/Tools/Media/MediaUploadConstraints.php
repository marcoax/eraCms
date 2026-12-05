<?php

namespace App\eraCms\Tools\Media;

use App\eraCms\Admin\Dictionary\MediaType;
use InvalidArgumentException;
use Symfony\Component\Mime\MimeTypes;

readonly class MediaUploadConstraints
{
    /**
     * @param  list<string>  $extensions
     */
    private function __construct(
        private array $extensions,
        private int $maxKilobytes,
        private ?int $maxDimension,
        private bool $isImage,
    ) {
        if ($this->extensions === []) {
            throw new InvalidArgumentException('Media extensions must not be empty.');
        }

        if ($this->maxKilobytes <= 0) {
            throw new InvalidArgumentException('Media max kilobytes must be a positive integer.');
        }

        if ($this->isImage && ($this->maxDimension === null || $this->maxDimension <= 0)) {
            throw new InvalidArgumentException('Image max dimension must be a positive integer.');
        }

        $mimeTypes = MimeTypes::getDefault();
        $allowedExtensions = config('eraCms.media.allowed_extensions');

        foreach ($this->extensions as $extension) {
            if ($mimeTypes->getMimeTypes($extension) === []) {
                throw new InvalidArgumentException("Unknown media extension [{$extension}].");
            }

            if (! in_array($extension, $allowedExtensions, true)) {
                throw new InvalidArgumentException("Unsupported media extension [{$extension}].");
            }
        }
    }

    /**
     * @param  list<string>  $additionalExtensions
     */
    public static function images(array $additionalExtensions = []): self
    {
        /** @var array{extensions: list<string>, max_kilobytes: int, max_dimension: int} $configuration */
        $configuration = config('eraCms.media.image');

        return new self(
            extensions: array_values(array_unique([
                ...$configuration['extensions'],
                ...$additionalExtensions,
            ])),
            maxKilobytes: $configuration['max_kilobytes'],
            maxDimension: $configuration['max_dimension'],
            isImage: true,
        );
    }

    public static function documents(): self
    {
        /** @var array{extensions: list<string>, max_kilobytes: int} $configuration */
        $configuration = config('eraCms.media.document');

        return new self(
            extensions: $configuration['extensions'],
            maxKilobytes: $configuration['max_kilobytes'],
            maxDimension: null,
            isImage: false,
        );
    }

    public static function avatar(): self
    {
        $images = self::images();

        /** @var array{max_kilobytes: int, max_dimension: int} $configuration */
        $configuration = config('eraCms.media.avatar');

        return new self(
            extensions: $images->extensions,
            maxKilobytes: $configuration['max_kilobytes'],
            maxDimension: $configuration['max_dimension'],
            isImage: true,
        );
    }

    public static function forMediaType(string $mediaType): self
    {
        return match ($mediaType) {
            MediaType::Doc->value => self::documents(),
            MediaType::Image->value => self::images(),
            default => throw new InvalidArgumentException("Unsupported media type [{$mediaType}]."),
        };
    }

    public static function mixed(): self
    {
        $images = self::images();
        $documents = self::documents();

        return new self(
            extensions: array_values(array_unique([
                ...$images->extensions,
                ...$documents->extensions,
            ])),
            maxKilobytes: max($images->maxKilobytes, $documents->maxKilobytes),
            maxDimension: null,
            isImage: false,
        );
    }

    /**
     * @return list<string>
     */
    public function validationRules(): array
    {
        $rules = [
            'mimes:'.implode(',', $this->extensions),
            'max:'.$this->maxKilobytes,
        ];

        if (! $this->isImage) {
            return $rules;
        }

        return [
            'image',
            ...$rules,
            'dimensions:max_width='.$this->maxDimension.',max_height='.$this->maxDimension,
        ];
    }

    /** @param array<array-key, mixed> $validation */
    public function accept(array $validation = []): string
    {
        $mimeTypes = MimeTypes::getDefault();
        $acceptedMimeTypes = [];

        foreach ($this->extensions($validation) as $extension) {
            $acceptedMimeTypes[] = $mimeTypes->getMimeTypes($extension)[0];
        }

        return implode(',', array_unique($acceptedMimeTypes));
    }

    /**
     * @param  array<array-key, mixed>  $validation
     * @return list<string>
     */
    public function extensions(array $validation = []): array
    {
        foreach ($validation as $rule) {
            if (is_string($rule) && str_starts_with($rule, 'mimes:')) {
                return explode(',', substr($rule, 6));
            }
        }

        return $this->extensions;
    }

    /**
     * @param  array<array-key, mixed>  $validation
     */
    public function acceptsImages(array $validation = []): bool
    {
        $mimeTypes = MimeTypes::getDefault();

        foreach ($this->extensions($validation) as $extension) {
            if (str_starts_with($mimeTypes->getMimeTypes($extension)[0], 'image/')) {
                return true;
            }
        }

        return false;
    }

    public function maxDimension(): ?int
    {
        return $this->maxDimension;
    }

    public function maxKilobytes(): int
    {
        return $this->maxKilobytes;
    }
}
