<?php

namespace App\eraCms\Tools\ValueObject;

class DataCropper
{
    public int $width = 400;

    public int $height = 400;

    public float $ratio = 1.0;

    public string $fill = '#ffffff';

    public string $extension = 'jpg';

    public function __construct(...$parameters)
    {
        $this->setOptions($parameters);
    }

    public static function toArray(...$parameters): array
    {
        return (array) new self(...$parameters);
    }

    /**
     * The browser options of a cropper configured by `$settings` (`ratio`, `fill`, `format`, `extension`, `width`,
     * `height`): the one place both the cropper field and the media cropper take them from.
     *
     * @param  array<string, mixed>  $settings
     * @return array{cropper: array<string, mixed>, canvas: array<string, mixed>}
     */
    public static function clientConfig(array $settings): array
    {
        $withoutNulls = fn (array $options): array => array_filter($options, fn ($value) => $value !== null);

        return [
            'cropper' => $withoutNulls(['aspectRatio' => $settings['ratio'] ?? null, 'viewMode' => 0, 'dragMode' => 'move']),
            'canvas' => $withoutNulls([
                'fillColor' => $settings['fill'] ?? null,
                'format' => $settings['format'] ?? null,
                'extension' => $settings['extension'] ?? null,
                'width' => $settings['width'] ?? null,
                'height' => $settings['height'] ?? null,
                'imageSmoothingEnabled' => true,
                'imageSmoothingQuality' => 'high',
            ]),
        ];
    }

    public function setOptions(array $parameters): void
    {
        foreach ($parameters as $param) {
            if (is_array($param)) {
                foreach ($param as $key => $value) {
                    $this->{$key} = $value;
                }
            }
        }
    }
}
