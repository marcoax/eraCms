<?php

namespace App\eraCms\Api\Admin\V1;

use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Api\Support\UnsupportedQueryParameterException;
use App\eraCms\Builders\AdminUserBuilder;
use App\eraCms\Domain\Admin\AdminSectionContext;
use App\eraCms\Searchable\SearchService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\AnonymousResourceCollection;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class SectionReadController extends BaseApiController
{
    /** The website's `api:per_page` sizes the user API only: the Admin API keeps `PER_PAGE`. */
    protected const ?string PER_PAGE_SETTING = null;

    public function __invoke(Request $request, string $section, ?string $id = null): JsonApiResource|AnonymousResourceCollection
    {
        $context = AdminSectionContext::forSection($section);
        abort_unless($context !== null && $context->config->apiEnabled(), 404);
        abort_unless($request->user('admin-api')->canManageSection($context->config), 403);

        $query = new SearchService($context->model(), $context->config, preserveUntranslated: true)
            ->handle(new SearchRequestTranslator($context->config, $context->model())->translate($request));

        if ($query instanceof AdminUserBuilder && ! cmsUserHasRole('su')) {
            $query->withoutSuperUsers();
        }

        // R38: the model's own `$with` plus the requested relationships, never the section's list
        // relations; per-record extras still load lazily. An include the operator may not read is
        // refused like an unknown one, as filters and sorts are.
        $query->setEagerLoads($context->model()->newQuery()->getEagerLoads());
        $includes = $this->includeNames($request);
        if ($includes !== []) {
            if (array_diff($includes, array_keys(new SectionResource($context->model())->toRelationships($request))) !== []) {
                throw new UnsupportedQueryParameterException('include');
            }
            $query->with($includes);
        }

        $resource = $id === null
            ? SectionResource::collection($this->paginate($query, $request, 'filter', 'sort'))
            : new SectionResource($query->findOrFail($id));

        return $resource->additional(['meta' => $this->localeMeta()]);
    }
}
