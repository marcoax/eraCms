<?php

namespace App\eraCms\Admin\Controllers;

use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Domain\Admin\AdminSectionContext;
use App\eraCms\Tools\Media\MediaFileUpload;
use App\eraCms\Tools\Media\MediaUploadConstraints;
use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

abstract class AjaxBaseMediaController extends Controller
{
    use JsonApiResponse;

    protected Collection $fieldspec;

    protected string $media;

    /**
     * The section of the host record whose Attached Media the request writes, named by the
     * `{section}` in the path that AdminParentRecordRole has authorized. Only a section that
     * shows the Media tab has Attached Media to write: any other answers 404, as the form offers no upload there.
     */
    protected function hostSection(string $section): AdminSectionContext
    {
        $context = AdminSectionContext::forSection($section) ?? throw new NotFoundHttpException('Unknown section.');

        if (! $context->config->showMedia()) {
            throw new NotFoundHttpException('The section has no Media tab.');
        }

        return $context;
    }

    /**
     * Resolve the model of the section the request names — AdminCrudRole has matched it to the
     * `{model}` in the path and authorized it — and load its field spec. The record the request
     * targets, when it names one, must exist: no file is stored for a missing record.
     */
    protected function resolveSectionModel(Request $request, string $mediaField): Model
    {
        $context = AdminSectionContext::fromSectionParameter($request);

        if ($context === null) {
            throw new NotFoundHttpException('Unknown section.');
        }

        if ($context->modelId !== null) {
            $context->findOrFail($context->modelId);
        }

        $item = $context->model();
        $this->fieldspec = collect($item->getFieldSpec());
        $this->media = $mediaField;

        return $item;
    }

    /**
     * @param  array<string, mixed>  $fieldSpec
     */
    protected function servesField(array $fieldSpec): bool
    {
        return true;
    }

    /**
     * @param  array{fullName: string, size: int, mediaType: string, disk: string, extension: string}  $fileDetails
     */
    protected function attachMedia(Model $item, array $fileDetails, Request $request): Media
    {
        $media = $this->createMedia($fileDetails, $request->integer('myImgType') ?: null);

        $item->media()->save($media);

        return $media;
    }

    /**
     * @param  array{fullName: string, size: int, mediaType: string, disk: string, extension: string}  $data
     */
    protected function createMedia(array $data, ?int $mediaCategoryId): Media
    {
        $media = new Media;
        $media->title = $data['fullName'];
        $media->file_name = $data['fullName'];
        $media->size = $data['size'];
        $media->collection_name = $data['mediaType'];
        $media->disk = $data['disk'];
        $media->media_category_id = $mediaCategoryId;
        $media->file_ext = $data['extension'];

        return $media;
    }

    /**
     * @return array{fullName: string, size: int, mediaType: string, disk: string, extension: string}
     */
    protected function uploadHandler(Request $request, string $field): array
    {
        $disk = data_get($this->fieldspec, $field.'.disk');
        $folder = data_get($this->fieldspec, $field.'.folder');

        /** @var UploadedFile $file every caller validates the upload first */
        $file = $request->file($this->media);

        return (new MediaFileUpload)->store($file, $disk ?? '', $folder ?? '');
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function getRules(string $field): ?array
    {
        $fieldSpec = data_get($this->fieldspec, $field);

        if (! is_array($fieldSpec) || ! $this->servesField($fieldSpec)) {
            return null;
        }

        $rules = data_get($fieldSpec, 'validation');

        return $rules ? [$this->media => $rules] : $this->mixedRules();
    }

    /**
     * @return array<string, list<string>>
     */
    protected function mixedRules(): array
    {
        return [$this->media => ['required', ...MediaUploadConstraints::mixed()->validationRules()]];
    }

    protected function validateMedia(Request $request, string $field): JsonResponse|true
    {
        $rules = $this->getRules($field);

        if ($rules === null) {
            return $this->hasUploadedFile($request)
                ? $this->responseWithError("Unknown media field [{$field}].")
                : $this->missingUploadResponse();
        }

        return $this->validateUploadedFile($request, $rules);
    }

    /**
     * @param  array<string, mixed>  $rules
     */
    protected function validateUploadedFile(Request $request, array $rules): JsonResponse|true
    {
        if (! $this->hasUploadedFile($request)) {
            return $this->missingUploadResponse();
        }

        // FilePond posts metadata with the file input name, so validate the file bag directly.
        $validator = Validator::make(
            [$this->media => $request->file($this->media)],
            $rules,
        );

        if ($validator->fails()) {
            return $this->responseWithError($validator->errors()->first());
        }

        return true;
    }

    private function hasUploadedFile(Request $request): bool
    {
        return $request->hasFile($this->media) && $request->file($this->media)->isValid();
    }

    private function missingUploadResponse(): JsonResponse
    {
        return $this->responseWithError(__('validation.uploaded', ['attribute' => $this->media]));
    }
}
