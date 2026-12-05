<?php

namespace App\eraCms\Admin\Controllers;

use App\eraCms\Admin\Requests\StoreCroppedMediaRequest;
use App\eraCms\Tools\Media\CroppedImageUpload;
use App\eraCms\Tools\Media\InvalidMediaDataException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AjaxImageCropperController extends AjaxBaseMediaController
{
    public function __invoke(StoreCroppedMediaRequest $request, string $section, string $id): JsonResponse
    {
        $context = $this->hostSection($section);

        if (! $context->config->showMediaCropper()) {
            throw new NotFoundHttpException('The Media tab of the section has no cropper.');
        }

        $item = $context->findOrFail($id);
        $cropperConfig = $context->config->mediaCropper();

        if (! is_array($cropperConfig)) {
            return $this->responseWithError("No cropper configuration for [{$section}].");
        }

        try {
            $fileDetails = (new CroppedImageUpload)->store(
                $request->string('image')->toString(),
                $request->string('filename')->toString(),
                collect($cropperConfig),
                'media',
                'images',
            );
        } catch (InvalidMediaDataException) {
            return $this->responseWithError('Unable to upload the file or file not valid');
        }

        $this->attachMedia($item, $fileDetails, $request);

        return $this->setData($fileDetails['mediaType'])->responseWithSuccess();
    }
}
