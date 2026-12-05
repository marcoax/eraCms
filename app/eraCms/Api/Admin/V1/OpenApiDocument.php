<?php

namespace App\eraCms\Api\Admin\V1;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Admin\Dictionary\SearchFieldType;
use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Domain\Admin\AdminSectionContext;
use App\Models\AdminUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * The OpenAPI 3.1 description of the Admin API as one operator may use it,
 * generated from `list.php`, the fieldspec and the type → normalizer map.
 *
 * It describes only what the API would serve that operator, by asking the code that
 * serves it: the sections `SectionReadController` opens to them, the attributes and
 * relationships `SectionResource` serializes, the filters and sort aliases
 * `SearchRequestTranslator` accepts. Each section is described on an empty record of
 * its model, so a fieldspec that depends on the record is described in its empty form.
 */
final class OpenApiDocument
{
    public const string MEDIA_TYPE = 'application/vnd.api+json';

    private const string RECORD_NOTE = 'Described on an empty record: where the fieldspec depends on the record or on the operator, the attributes may vary per record.';

    public function __construct(private AdminUser $operator, private Request $request) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $tags = [];
        $paths = [];
        $schemas = [];

        foreach ($this->readableSections() as $context) {
            $section = $context->section;
            $model = $context->model();
            $resource = SectionResource::inSection($model, $section);
            $relationships = array_keys($resource->toRelationships($this->request));
            $query = new SearchRequestTranslator($context->config, $model);

            $tags[] = ['name' => $section, 'description' => $context->config->label()];
            $schemas[$section] = $this->resourceSchema($section, $model, $resource->toAttributes($this->request), $relationships);
            $paths['/'.$section] = ['get' => $this->indexOperation($section, $query, $relationships)];
            $paths['/'.$section.'/{id}'] = ['get' => $this->showOperation($section, $relationships)];
        }

        return [
            'openapi' => '3.1.0',
            'info' => [
                'title' => config('app.name').' Admin API',
                'version' => 'v1',
                'description' => 'Generated for the operator requesting it: only the sections, attributes, relationships, '
                    .'filters and sort aliases they may read. '.self::RECORD_NOTE,
            ],
            'servers' => [['url' => url('api/admin/v1')]],
            'security' => [['bearerAuth' => []]],
            'tags' => $tags,
            'paths' => $paths === [] ? (object) [] : $paths,
            'components' => [
                'securitySchemes' => [
                    'bearerAuth' => ['type' => 'http', 'scheme' => 'bearer', 'description' => 'An Admin API token generated from the operator profile.'],
                ],
                'schemas' => [...$schemas, ...$this->sharedSchemas()],
                'responses' => $this->errorResponses(),
            ],
        ];
    }

    /**
     * The sections the operator may read through the Admin API, with the checks
     * `SectionReadController` applies: the section opts in and the operator manages it.
     *
     * @return list<AdminSectionContext>
     */
    private function readableSections(): array
    {
        $sections = [];

        foreach (array_keys((array) config('eraCms.admin.list.section')) as $section) {
            $context = AdminSectionContext::forSection((string) $section);

            if ($context !== null && $context->config->apiEnabled() && $this->operator->canManageSection($context->config)) {
                $sections[] = $context;
            }
        }

        return $sections;
    }

    /**
     * @param  array<string, mixed>  $attributes  What `SectionResource` serializes for the empty record.
     * @param  list<string>  $relationships
     * @return array<string, mixed>
     */
    private function resourceSchema(string $section, Model&HasFieldSpec $model, array $attributes, array $relationships): array
    {
        $fieldSpec = $model->getFieldSpec();
        $properties = [];
        foreach (array_keys($attributes) as $name) {
            $schema = $this->attributeSchema((string) $name, $fieldSpec, $model);
            // Any value: `{}` in JSON, never the `[]` an empty PHP array encodes to.
            $properties[$name] = $schema === [] ? (object) [] : $schema;
        }

        $schema = [
            'type' => 'object',
            'description' => self::RECORD_NOTE,
            'required' => ['type', 'id'],
            'properties' => [
                'type' => ['const' => $section],
                'id' => ['type' => 'string'],
                'attributes' => ['type' => 'object', 'properties' => $properties === [] ? (object) [] : $properties],
            ],
        ];

        if ($relationships !== []) {
            $schema['properties']['relationships'] = [
                'type' => 'object',
                'properties' => array_fill_keys($relationships, ['$ref' => '#/components/schemas/Relationship']),
            ];
        }

        return $schema;
    }

    /**
     * @param  array<string, array<string, mixed>>  $fieldSpec
     * @return array<string, mixed>
     */
    private function attributeSchema(string $name, array $fieldSpec, Model $model): array
    {
        $url = ['type' => ['string', 'null'], 'format' => 'uri'];
        $type = $fieldSpec[$name]['type'] ?? null;

        if (in_array($type, [FormInputType::MEDIA->value, FormInputType::FILEUPLOAD->value, FormInputType::FILEMANAGER->value], true)) {
            return $url;
        }

        if ($name === 'is_active') {
            return ['type' => 'boolean'];
        }

        if ($type !== null) {
            return FieldNormalizer::schemaFor(config('eraCms.api.fields.normalizers.'.$type));
        }

        return match (true) {
            in_array($name, [$model->getCreatedAtColumn(), $model->getUpdatedAtColumn()], true) => FieldNormalizer::schemaFor([FieldNormalizer::class, 'timestamp']),
            in_array($name, ['image', 'thumbnail'], true) => $url,
            default => [],
        };
    }

    /**
     * @param  list<string>  $relationships
     * @return array<string, mixed>
     */
    private function indexOperation(string $section, SearchRequestTranslator $query, array $relationships): array
    {
        $parameters = [];

        foreach ($query->filterableFields() as $key => $field) {
            $type = SearchFieldType::fromField($field);
            $parameters[] = [
                'name' => 'filter['.$key.']',
                'in' => 'query',
                'description' => 'Search Field `'.$key.'` of the section ('.$type->value.').',
                'schema' => in_array($type, [SearchFieldType::DATE, SearchFieldType::DATE_RANGE], true)
                    ? ['type' => 'string', 'format' => 'date']
                    : ['type' => 'string'],
            ];
        }

        $sortable = $query->sortableAliases();
        if ($sortable !== []) {
            $parameters[] = [
                'name' => 'sort',
                'in' => 'query',
                'description' => 'Comma-separated aliases, `-` for descending. Aliases: '.implode(', ', $sortable).'.',
                'schema' => ['type' => 'string'],
            ];
        }

        $parameters = [
            ...$parameters,
            ...$this->documentParameters($section, $relationships),
            ['name' => 'page', 'in' => 'query', 'schema' => ['type' => 'integer', 'minimum' => 1]],
            ['name' => 'per_page', 'in' => 'query', 'schema' => [
                'type' => 'integer', 'minimum' => 1, 'maximum' => BaseApiController::MAX_PER_PAGE, 'default' => BaseApiController::PER_PAGE,
            ]],
        ];

        return [
            'tags' => [$section],
            'operationId' => $section.'.index',
            'summary' => 'List '.$section,
            'parameters' => $parameters,
            'responses' => [
                '200' => $this->document([
                    'data' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/'.$section]],
                    'links' => ['type' => 'object'],
                ]),
                '401' => ['$ref' => '#/components/responses/Unauthorized'],
                '403' => ['$ref' => '#/components/responses/Forbidden'],
                '422' => ['$ref' => '#/components/responses/UnprocessableEntity'],
            ],
        ];
    }

    /**
     * @param  list<string>  $relationships
     * @return array<string, mixed>
     */
    private function showOperation(string $section, array $relationships): array
    {
        return [
            'tags' => [$section],
            'operationId' => $section.'.show',
            'summary' => 'Show one record of '.$section,
            'parameters' => [
                ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                ...$this->documentParameters($section, $relationships),
            ],
            'responses' => [
                '200' => $this->document(['data' => ['$ref' => '#/components/schemas/'.$section]]),
                '401' => ['$ref' => '#/components/responses/Unauthorized'],
                '403' => ['$ref' => '#/components/responses/Forbidden'],
                '404' => ['$ref' => '#/components/responses/NotFound'],
                '422' => ['$ref' => '#/components/responses/UnprocessableEntity'],
            ],
        ];
    }

    /**
     * @param  list<string>  $relationships
     * @return list<array<string, mixed>>
     */
    private function documentParameters(string $section, array $relationships): array
    {
        $parameters = [[
            'name' => 'fields['.$section.']',
            'in' => 'query',
            'description' => 'Comma-separated attributes to serve.',
            'schema' => ['type' => 'string'],
        ]];

        if ($relationships !== []) {
            $parameters[] = [
                'name' => 'include',
                'in' => 'query',
                'description' => 'Comma-separated relationships to include: '.implode(', ', $relationships).'. Any other name answers 422.',
                'schema' => ['type' => 'string'],
            ];
        }

        return $parameters;
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    private function document(array $properties): array
    {
        return [
            'description' => 'OK',
            'content' => [self::MEDIA_TYPE => ['schema' => [
                'type' => 'object',
                'required' => ['data'],
                'properties' => [
                    ...$properties,
                    'included' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/ResourceObject']],
                    'meta' => ['$ref' => '#/components/schemas/Meta'],
                ],
            ]]],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function sharedSchemas(): array
    {
        $identifier = [
            'type' => 'object',
            'required' => ['type', 'id'],
            'properties' => ['type' => ['type' => 'string'], 'id' => ['type' => 'string']],
        ];

        return [
            'ResourceIdentifier' => $identifier,
            'ResourceObject' => [
                ...$identifier,
                'properties' => [...$identifier['properties'], 'attributes' => ['type' => 'object']],
            ],
            'Relationship' => [
                'type' => 'object',
                'properties' => ['data' => ['oneOf' => [
                    ['type' => 'null'],
                    ['$ref' => '#/components/schemas/ResourceIdentifier'],
                    ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/ResourceIdentifier']],
                ]]],
            ],
            'Meta' => [
                'type' => 'object',
                'properties' => [
                    'locale' => ['type' => 'string'],
                    'available_locales' => ['type' => 'array', 'items' => ['type' => 'string']],
                ],
            ],
            'Errors' => [
                'type' => 'object',
                'required' => ['errors'],
                'properties' => ['errors' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => [
                        'status' => ['type' => 'string'],
                        'title' => ['type' => 'string'],
                        'detail' => ['type' => 'string'],
                        'source' => ['type' => 'object', 'properties' => ['parameter' => ['type' => 'string']]],
                    ],
                ]]],
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function errorResponses(): array
    {
        $responses = [];

        foreach (['Unauthorized' => 'Missing or invalid token', 'Forbidden' => 'The operator does not manage the section',
            'NotFound' => 'No such record', 'UnprocessableEntity' => 'Unsupported query parameter'] as $name => $description) {
            $responses[$name] = [
                'description' => $description,
                'content' => [self::MEDIA_TYPE => ['schema' => ['$ref' => '#/components/schemas/Errors']]],
            ];
        }

        return $responses;
    }
}
