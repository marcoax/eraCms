<?php

namespace App\eraCms\Admin\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AjaxUploadifiveMediaController extends AjaxBaseMediaController
{
    public function __invoke(Request $request, string $section, string $id): JsonResponse
    {
        $field = $request->string('key')->toString();
        $context = $this->hostSection($section);
        $item = $context->findOrFail($id);

        $this->fieldspec = collect($item->getFieldSpec());
        $this->media = 'Filedata';

        // The Media tab uploads generic files that answer to no field spec; its section decides which kinds.
        $response = $this->validateUploadedFile($request, [$this->media => ['required', ...$context->config->mediaUploadConstraints()->validationRules()]]);

        if ($response !== true) {
            return $response;
        }

        $fileDetails = $this->uploadHandler($request, $field);

        $this->attachMedia($item, $fileDetails, $request);

        return $this->setData($fileDetails['mediaType'])->responseWithSuccess();
    }
}
