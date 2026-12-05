<?php

namespace App\eraCms\Admin\Controllers;

use App\eraCms\Domain\Admin\AdminSectionContext;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AjaxMediaListController extends AjaxController
{
    public function updateMediaList(string $section, string $id, string $mediaType): View
    {
        $record = AdminSectionContext::forSection($section)?->findOrFail($id);
        abort_if($record === null, 404);

        return view('admin.helper.'.($mediaType === 'images' ? 'images_list_gallery' : 'docs_list'), ['article' => $record]);
    }

    /**
     * Saves the order of one gallery of the section record, in steps of ten. Every media sorted
     * must be the record's own in that gallery: a set with any other is not found, and nothing moves.
     */
    public function updateMediaSortList(Request $request, string $section, string $id, string $mediaType): JsonResponse
    {
        $validated = $request->validate([
            'media' => ['required', 'list'],
            'media.*' => ['integer', 'distinct'],
        ]);

        $record = AdminSectionContext::forSection($section)?->findOrFail($id);
        abort_unless($record !== null && method_exists($record, 'media'), 404);

        $mediaIds = array_map(intval(...), $validated['media']);
        /** @var Collection<int, Media> $gallery */
        $gallery = $record->media()->where('collection_name', $mediaType)->whereKey($mediaIds)->get()->keyBy('id');
        abort_if($gallery->count() !== count($mediaIds), 404);

        DB::transaction(function () use ($mediaIds, $gallery) {
            foreach ($mediaIds as $position => $mediaId) {
                $media = $gallery[$mediaId];
                $media->sort = ($position + 1) * 10;
                $media->save();
            }
        });

        return $this->responseWithSuccess();
    }

    public function updateImagePublication(Request $request, string $section, string $id): JsonResponse
    {
        $validated = $request->validate([
            'media' => ['required', 'integer'],
            'is_active' => ['required', Rule::in(['0', '1'])],
        ]);

        $record = AdminSectionContext::forSection($section)?->findOrFail($id);
        abort_unless($record !== null && method_exists($record, 'gallery'), 404);

        /** @var Media $media */
        $media = $record->gallery()->whereKey($validated['media'])->firstOrFail();
        $media->is_active = $request->boolean('is_active');
        $media->save();

        return $this->setData(['id' => $media->id, 'is_active' => $media->is_active])->responseWithSuccess(trans('admin.message.data_updated'));
    }
}
