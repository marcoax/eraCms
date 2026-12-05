<?php

namespace App\eraCms\Api\Support;

use App\eraCms\Tools\SettingHelper;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class BaseApiController extends Controller
{
    use JsonApiResponse;

    /**
     * The default page size of the content collections.
     *
     * Resolve it as `static::PER_PAGE` so a controller whose page size is
     * dictated by something else — a store grid, for instance — can redeclare
     * the constant instead of going back to a literal.
     */
    public const PER_PAGE = 10;

    public const MAX_PER_PAGE = 100;

    /**
     * The setting an installer sizes the collections with, between the client's
     * `per_page` and `static::PER_PAGE`. Redeclared null by a controller the
     * website's setting must not size, such as the Admin API's.
     */
    protected const ?string PER_PAGE_SETTING = 'api:per_page';

    protected function perPage(Request $request): int
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.static::MAX_PER_PAGE],
        ]);

        if (isset($validated['per_page'])) {
            return (int) $validated['per_page'];
        }

        if (static::PER_PAGE_SETTING === null) {
            return static::PER_PAGE;
        }

        $configuredPageSize = filter_var(SettingHelper::getOption(static::PER_PAGE_SETTING), FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => 1,
                'max_range' => static::MAX_PER_PAGE,
            ],
        ]);

        return $configuredPageSize === false ? static::PER_PAGE : $configuredPageSize;
    }

    /**
     * The pagination links keep `per_page` and every other query parameter the
     * endpoint understands (`$preserved`, e.g. `filter`, `sort`), never the rest.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return LengthAwarePaginator<int, TModel>
     */
    protected function paginate(Builder $query, Request $request, string ...$preserved): LengthAwarePaginator
    {
        return $query
            ->paginate($this->perPage($request))
            ->appends($request->only('per_page', ...$preserved));
    }

    /**
     * The relations to eager load for this request (R38).
     *
     * `JsonApiResource` resolves includes with `loadMissing()` on each resource
     * instance, so a collection pays one query per record unless the relation is
     * already loaded. The requested includes are raw user input: intersecting
     * them with the resource's own `$relationships` is what keeps a client from
     * loading any relation the model happens to have.
     *
     * @param  class-string<JsonApiResource>  $resourceClass
     * @return array<int, string>
     */
    protected function includesFor(string $resourceClass, Request $request): array
    {
        /** @var array<string, class-string<JsonApiResource>> $declared */
        $declared = get_class_vars($resourceClass)['relationships'] ?? [];

        return $this->requestedIncludes(array_keys($declared), $request);
    }

    /**
     * The requested includes among the declared relation names, for a resource
     * whose relationships are not a static `$relationships` property (R38).
     *
     * @param  array<int, string>  $declared
     * @return array<int, string>
     */
    protected function requestedIncludes(array $declared, Request $request): array
    {
        return array_values(array_intersect($declared, $this->includeNames($request)));
    }

    /**
     * The relation names the client asked to include, first level only:
     * `tags.media` is eager loaded as `tags`, the nested part is resolved by
     * the framework on the related collection.
     *
     * @return array<int, string>
     */
    protected function includeNames(Request $request): array
    {
        return array_values(array_unique(array_filter(array_map(
            static fn (string $include): string => Str::before(trim($include), '.'),
            explode(',', $request->string('include')->toString())
        ))));
    }

    /**
     * The negotiated language is a property of the response, not of a single
     * record, so it lives in the document's top-level meta. On `index`
     * it merges with the pagination meta Laravel already produces.
     *
     * @return array{locale: string, available_locales: array<int, string>}
     */
    protected function localeMeta(): array
    {
        return [
            'locale' => app()->getLocale(),
            'available_locales' => array_keys(config('app.locales')),
        ];
    }
}
