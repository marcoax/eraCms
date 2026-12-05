<?php

namespace App\eraCms\Admin\Controllers;

use App\eraCms\Admin\Requests\AdminListFieldRequest;
use App\eraCms\Admin\Requests\StoreFileManagerMediaRequest;
use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Domain\Admin\AdminSectionContext;
use App\eraCms\Tools\AdminUrl;
use App\eraCms\Tools\Contracts\ClearsCache;
use App\eraCms\Tools\Media\MediaFileUpload;
use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;

class AjaxController extends Controller
{
    use JsonApiResponse;

    private array $responseContainer = ['status' => 'ko', 'message' => '', 'error' => '', 'data' => ''];

    public function update(AdminListFieldRequest $request, string $section, string $id): JsonResponse
    {
        $object = $request->target();
        $value = $request->input('value');
        ['attribute' => $attribute, 'locale' => $locale] = $request->submittedField();

        if ($locale !== null) {
            $object->translateOrNew($locale)->{$attribute} = $value;
        } else {
            $object->{$attribute} = $value;
        }

        $object->save();
        if ($object instanceof ClearsCache) {
            $object->clearCache();
        }

        return $this->setData($object)->responseWithSuccess(trans('admin.message.data_updated'));
    }

    public function delete(string $section, string $id): JsonResponse
    {
        $context = AdminSectionContext::forSection($section);
        abort_if($context === null, 404);
        $context->findOrFail($id)->delete();

        return $this->setData(['redirect' => new AdminUrl()->returnToList($context->config)])
            ->responseWithSuccess(trans('admin.message.data_deleted'));
    }

    public function responseHandler(): JsonResponse
    {
        return response()->json($this->responseContainer);
    }

    public function uploadFileManager(StoreFileManagerMediaRequest $request): JsonResponse
    {
        /** @var UploadedFile $file the form request requires it */
        $file = $request->file('Filedata');
        $fileData = (new MediaFileUpload)->store($file);

        $media = new Media;
        $media->title = $fileData['fullName'];
        $media->file_name = $fileData['fullName'];
        $media->size = $fileData['size'];
        $media->collection_name = $fileData['mediaType'];
        $media->file_ext = $fileData['extension'];
        $media->disk = $fileData['disk'];
        $media->save();

        $this->responseContainer['status'] = 'OK';
        $this->responseContainer['id'] = $media->id;
        $this->responseContainer['data'] = $fileData['mediaType'];

        return $this->responseHandler();
    }

    protected function isTranslatableField($model, $key): bool
    {
        return property_exists($model, 'translatedAttributes') && in_array($key, $model->translatedAttributes);
    }
}
