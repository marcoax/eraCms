<?php

namespace App\eraCms\Api\User\V1;

use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Resources\CourseResource;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CourseController extends BaseApiController
{
    /**
     * A calendar of what is still to come: `upcoming()` carries the whole
     * query — active, starting today or later, soonest first with the primary
     * key as tie-break (R39). Courses carry no translations, so the flag is the
     * only visibility condition and `publishedTranslated()` does not apply.
     *
     * `show` calls the same scope, as R23 demands: a course that has already
     * started is gone from the calendar and answers 404 on its own id too.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return CourseResource::collection($this->paginate(
            Course::query()
                ->upcoming()
                ->with($this->includesFor(CourseResource::class, $request)),
            $request,
        ))->additional(['meta' => $this->localeMeta()]);
    }

    public function show(int $id): CourseResource
    {
        return (new CourseResource(Course::query()->upcoming()->findOrFail($id)))
            ->additional(['meta' => $this->localeMeta()]);
    }
}
