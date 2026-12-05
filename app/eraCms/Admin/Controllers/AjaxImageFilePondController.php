<?php

namespace App\eraCms\Admin\Controllers;

use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Admin\Dictionary\MediaDiskType;
use App\eraCms\Tools\ValueObject\MediaDisk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AjaxImageFilePondController extends AjaxBaseMediaController
{
    /**
     * Stores the file of a quick edit modal upload field; the section in the `section`
     * parameter authorizes it, the path names the model, the field and the record.
     *
     * @throws \Exception
     */
    public function __invoke(Request $request, string $model, string $field): JsonResponse
    {
        $this->resolveSectionModel($request, 'filePond');

        $response = $this->validateMedia($request, $field);
        if ($response !== true) {
            return $response;
        }

        $mediaType = data_get($this->fieldspec, $field.'.mediaType');
        $disk = MediaDisk::fromString(mediaType: $mediaType);

        return $this->storeFile($request, $disk, $field);
    }

    /**
     * Only the modal's upload fields arrive here; a page field has its own endpoint.
     *
     * @param  array<string, mixed>  $fieldSpec
     */
    protected function servesField(array $fieldSpec): bool
    {
        return data_get($fieldSpec, 'type') === FormInputType::FILEUPLOAD->value;
    }

    private function storeFile(Request $request, MediaDiskType $disk, string $field): JsonResponse
    {
        $folder = data_get($this->fieldspec, $field.'.folder');
        $extension = $request->file($this->media)->extension();
        $randomFilename = Str::random(20);
        $filename = $randomFilename.'.'.$extension;
        $filePath = $request->file($this->media)->storeAs($folder, $filename, $disk->value);
        $storage = Storage::disk($disk->value);

        $data = [
            'location' => $storage->url($filePath),
            'url' => url($storage->url($filePath)),
            'file_name' => $filename,
        ];

        return $this->setData($data)->responseWithSuccess();
    }
}
