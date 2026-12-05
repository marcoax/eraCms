<?php

namespace App\eraCms\Tools\Media;

/**
 * Null width/height means "derive from the source aspect ratio".
 */
final readonly class ImageVariantRequest
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public ?int $width,
        public ?int $height,
        public ImageFit $fit,
        public string $position,
        public string $format,
        public int $quality,
        public string $matte,
        public array $filters,
    ) {}

    /**
     * The legacy 'a' (absolute source) and 'e' (echo) flags are intentionally ignored.
     *
     * @param  array{w?: int|string, h?: int|string, c?: string, p?: string, format?: string, q?: int|string, matte?: string, filter?: array<string, mixed>}  $args
     */
    public static function fromLegacyArgs(array $args): self
    {
        $defaults = config('eraCms.image.defaults');
        $arg = fn (string $name) => array_key_exists($name, $args) ? $args[$name] : $defaults[$name];

        return new self(
            width: self::dimension($args['w'] ?? null),
            height: self::dimension($args['h'] ?? null),
            fit: ImageFit::fromLegacy((string) $arg('c')),
            position: (string) $arg('p'),
            format: (string) $arg('format'),
            quality: (int) $arg('q'),
            matte: (string) $arg('matte'),
            filters: (array) ($args['filter'] ?? []),
        );
    }

    private static function dimension(int|string|null $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $numeric = preg_replace('/([A-Za-z])+/', '', (string) $value);

        return $numeric === '' ? null : (int) $numeric;
    }
}
