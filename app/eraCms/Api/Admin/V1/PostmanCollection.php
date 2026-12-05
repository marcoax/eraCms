<?php

namespace App\eraCms\Api\Admin\V1;

/**
 * The Postman v2.1 collection of an `OpenApiDocument`: one folder per
 * section, one request per operation, with the `{{base_url}}` and `{{token}}`
 * variables. It is converted from the operator's document, so it lists exactly what
 * the document does. Optional query parameters are listed disabled.
 */
final class PostmanCollection
{
    public const string SCHEMA = 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json';

    /**
     * @param  array<string, mixed>  $document  An `OpenApiDocument` array.
     * @return array<string, mixed>
     */
    public static function fromOpenApi(array $document): array
    {
        $folders = [];
        foreach (is_array($document['paths']) ? $document['paths'] : [] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                $folders[$operation['tags'][0] ?? ''][] = self::request((string) $path, (string) $method, $operation);
            }
        }

        $descriptions = array_column($document['tags'] ?? [], 'description', 'name');

        return [
            'info' => [
                'name' => $document['info']['title'],
                'description' => $document['info']['description'],
                'schema' => self::SCHEMA,
            ],
            'auth' => ['type' => 'bearer', 'bearer' => [['key' => 'token', 'value' => '{{token}}', 'type' => 'string']]],
            'variable' => [
                ['key' => 'base_url', 'value' => $document['servers'][0]['url'] ?? '', 'type' => 'string'],
                ['key' => 'token', 'value' => '', 'type' => 'string'],
            ],
            'item' => array_map(
                fn (string $name, array $requests): array => ['name' => $name, 'description' => $descriptions[$name] ?? '', 'item' => $requests],
                array_map(strval(...), array_keys($folders)),
                array_values($folders),
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $operation
     * @return array<string, mixed>
     */
    private static function request(string $path, string $method, array $operation): array
    {
        $segments = array_map(
            fn (string $segment): string => preg_replace('/^\{(.+)\}$/', ':$1', $segment) ?? $segment,
            explode('/', trim($path, '/')),
        );

        $query = [];
        $variables = [];
        foreach ($operation['parameters'] ?? [] as $parameter) {
            $entry = ['key' => $parameter['name'], 'value' => '', 'description' => $parameter['description'] ?? ''];
            if ($parameter['in'] === 'path') {
                $variables[] = $entry;
            } elseif ($parameter['in'] === 'query') {
                $query[] = [...$entry, 'disabled' => true];
            }
        }

        $url = [
            'raw' => '{{base_url}}/'.implode('/', $segments),
            'host' => ['{{base_url}}'],
            'path' => $segments,
            'query' => $query,
        ];
        if ($variables !== []) {
            $url['variable'] = $variables;
        }

        return [
            'name' => $operation['summary'] ?? $operation['operationId'] ?? $method.' '.$path,
            'request' => [
                'method' => strtoupper($method),
                'header' => [['key' => 'Accept', 'value' => OpenApiDocument::MEDIA_TYPE]],
                'url' => $url,
            ],
        ];
    }
}
