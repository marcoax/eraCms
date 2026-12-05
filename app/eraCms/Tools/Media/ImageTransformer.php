<?php

namespace App\eraCms\Tools\Media;

interface ImageTransformer
{
    public function transform(string $sourcePath, ImageVariantRequest $request): string;
}
