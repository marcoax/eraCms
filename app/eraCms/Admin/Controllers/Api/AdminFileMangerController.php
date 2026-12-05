<?php

namespace App\eraCms\Admin\Controllers\Api;

use App\eraCms\Admin\FormProcessing\AdminFormWriteContext;
use App\eraCms\Admin\FormProcessing\AdminTranslationWriter;
use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Domain\Media\Action\DeleteMediaAction;
use App\eraCms\Domain\Media\Resource\AdminMediaResource;
use App\eraCms\Tools\ErrorCodes;
use App\Models\Media;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminFileMangerController
{
    use JsonApiResponse;

    private Request $request;

    /** Lists the Media Library, prioritizing the optional selected media ID without treating it as an owner. */
    public function index(Request $request): JsonResponse
    {
        $this->request = $request;
        $id = $request->route('id');
        $object = Media::when($id, function ($query) use ($id) {
            $query->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$id]);
        })
            ->when($request->get('collection'), function ($query) use ($request) {
                $query->where('collection_name', $request->get('collection'));
            })
            ->when($request->get('media_category_id'), function ($query) use ($request) {
                $query->where('media_category_id', $request->get('media_category_id'));
            })
            ->library()
            ->orderBy('id', 'DESC')
            ->get();
        $items = AdminMediaResource::collection($object);

        return $this->setData($items)->responseWithSuccess();
    }

    public function edit(int $id): View|JsonResponse
    {
        $media = Media::library()->find($id);
        if ($media) {
            return view('admin.helper.filemanager-edit', ['media' => $media]);
        }

        return $this->responseNotFound(__('api.errors.item_not_found'), ErrorCodes::MediaNotFound)
            ->setHttpStatus(404)->apiResponse();
    }

    /**
     * Saves Media Library metadata only; Attached Media are edited through their host record.
     * Like the translations, a base field the request does not carry keeps its stored value.
     */
    public function update(int $id, Request $request): JsonResponse
    {
        $article = Media::library()->find($id);
        if (! $article instanceof Media) {
            return $this->responseNotFound(__('api.errors.item_not_found'), ErrorCodes::MediaNotFound)
                ->setHttpStatus(404)->apiResponse();
        }

        $context = AdminFormWriteContext::for($request, $article);

        foreach ($article->getFillable() as $field) {
            if (! $context->isTranslatedAttribute($field) && $context->isSubmitted($field)) {
                $article->$field = $context->input($field);
            }
        }

        $article->save();

        new AdminTranslationWriter($context)->writeTranslations();

        return $this->responseSuccess(__('api.messages.data_update'))->apiResponse();
    }

    /**
     * The file manager deletes only what the file manager shows: `index()` lists the
     * Media Library, so an Attached Media is not found here even though it exists.
     */
    public function deleteMedia(int $id): JsonResponse
    {
        $media = Media::library()->find($id);

        if (! $media instanceof Media) {
            return $this->responseNotFound(__('api.errors.item_not_found'), ErrorCodes::MediaNotFound)
                ->setHttpStatus(404)->apiResponse();
        }

        if (! $media->canBeDeleted()) {
            return $this->responseWithError(__('admin.file_manager.in_use'), ErrorCodes::MediaInUse);
        }

        (new DeleteMediaAction($media))->execute();

        return $this->responseWithSuccess(__('admin.file_manager.deleted'));
    }
}
