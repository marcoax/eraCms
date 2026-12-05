<?php

namespace App\eraCms\Admin\Controllers\Api;

use App\eraCms\Admin\AdminFormFieldsProcessor;
use App\eraCms\Admin\Requests\AttachedMediaFormRequest;
use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Domain\Admin\AdminSectionContext;
use App\eraCms\Domain\Admin\Resource\AdminBaseResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;

/**
 * The image and document galleries of a record's page: the media modal and the delete
 * buttons. The path names the record through its section, so a media the record does
 * not own — another record's, a Media Library one — is not found.
 */
class AdminAttachedMediaController
{
    use JsonApiResponse;

    public function edit(string $section, string $id, int $media): JsonResponse
    {
        $data = new AdminBaseResource($this->attachedMedia($section, $id, $media));

        return $this->setData(data: $data)->responseSuccess()->apiResponse();
    }

    public function update(AttachedMediaFormRequest $request, string $section, string $id, int $media): JsonResponse
    {
        $item = $this->attachedMedia($section, $id, $media);
        new AdminFormFieldsProcessor($request)->requestFieldHandler(model: $item);

        $data = new AdminBaseResource($item);

        return $this->setData(data: $data)->responseSuccess()->apiResponse();
    }

    public function destroy(string $section, string $id, int $media): JsonResponse
    {
        $this->attachedMedia($section, $id, $media)->delete();

        return $this->responseWithSuccess(__('admin.file_manager.deleted'));
    }

    private function attachedMedia(string $section, string $id, int $media): Media
    {
        $record = AdminSectionContext::forSection($section)?->findOrFail($id);
        abort_unless($record !== null && method_exists($record, 'media'), 404);

        return $record->media()->whereIn('collection_name', ['images', 'docs'])->findOrFail($media);
    }
}
