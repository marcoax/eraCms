<?php

namespace App\eraCms\Api\User\V1;

use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProjectController extends BaseApiController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return ProjectResource::collection($this->paginate(
            Project::query()
                ->publicListing()
                ->with($this->includesFor(ProjectResource::class, $request)),
            $request,
        ))->additional(['meta' => $this->localeMeta()]);
    }

    public function show(int $id): ProjectResource
    {
        return (new ProjectResource(Project::query()->publishedTranslated()->findOrFail($id)))
            ->additional(['meta' => $this->localeMeta()]);
    }
}
