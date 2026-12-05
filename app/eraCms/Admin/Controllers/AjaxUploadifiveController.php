<?php

namespace App\eraCms\Admin\Controllers;

use App\eraCms\Admin\Dictionary\UploadDestination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AjaxUploadifiveController extends AjaxBaseMediaController
{
    /**
     * Stores the file of a page upload field before the form is saved; the section in the
     * `section` parameter authorizes it and names the model, the body names the field.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $field = $request->string('key')->toString();

        $this->resolveSectionModel($request, 'Filedata');

        $response = $this->validateMedia($request, $field);
        if ($response !== true) {
            return $response;
        }

        $fileDetails = $this->uploadHandler($request, $field);

        return $this->setData($fileDetails)->responseWithSuccess();
    }

    /**
     * Only a server-destination field uploads here; the others leave with the form submit.
     *
     * @param  array<string, mixed>  $fieldSpec
     */
    protected function servesField(array $fieldSpec): bool
    {
        return UploadDestination::of($fieldSpec) === UploadDestination::Server;
    }
}
