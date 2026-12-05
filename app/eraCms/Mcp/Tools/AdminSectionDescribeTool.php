<?php

namespace App\eraCms\Mcp\Tools;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Domain\Admin\Service\AdminSectionResolver;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use UnexpectedValueException;
use Uri\Rfc3986\Uri;

#[Name('admin_section_describe')]
#[IsReadOnly]
#[Description('Describe an Admin Section by its exact key from admin_section_list in the `section` map of config/eraCms/admin/list.php, including link-only entries. Reports its Dashboard Group, configured destination (external links show only scheme and host; an `extra_url` that is neither an http(s) URL nor a resource name is reported as unrecognized_resource_override, without its value), dashboard card flag, roles checked for an operator and optional visibility predicate. Null roles means no role restriction is configured, not that access is granted. Does not evaluate operator access.')]
class AdminSectionDescribeTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $key = $request->get('key');

        if (! is_string($key) || Str::trim($key) === '') {
            return Response::error(__('mcp.admin_section_describe.invalid_key'));
        }

        $entries = config('eraCms.admin.list.section', []);
        $entry = $entries[$key] ?? null;

        if (! is_array($entry)) {
            return Response::error(__('mcp.admin_section_describe.unknown_key', ['key' => $key]));
        }

        $section = AdminSectionConfig::fromArray($entry, $key);

        try {
            $roles = $section->roleNames();
        } catch (UnexpectedValueException) {
            return Response::error(__('mcp.admin_section_describe.invalid_roles', ['key' => $key]));
        }

        $model = $entry['model'] ?? null;
        $model = is_string($model) && filled($model) ? $model : null;
        $predicate = $entry['visible_if'] ?? null;

        return Response::structured([
            'key' => $key,
            'title' => $section->title(),
            'section' => $section->dashboardSection(),
            'config_file' => 'config/eraCms/admin/list.php',
            'model' => $model,
            'destination' => $this->destination($entry, $model),
            'dashboard_card' => (bool) data_get($entry, 'menu.home', false),
            'roles' => is_array($roles) ? array_values($roles) : $roles,
            'visible_if' => is_string($predicate) ? $predicate : null,
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return ['key' => $schema->string()->description('Exact Admin Section key from admin_section_list.')->required()];
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return array{type: 'named_route', route: string}|array{type: 'admin_resource'|'model_list', resource: string}|array{type: 'external', scheme: string, host: string}|array{type: 'unrecognized_resource_override'}|null
     */
    private function destination(array $entry, ?string $model): ?array
    {
        ['source' => $source, 'value' => $value] = AdminSectionResolver::destination(array_filter([
            'route' => $entry['route'] ?? null,
            'extra_url' => $entry['extra_url'] ?? null,
            'model' => $model,
        ], is_string(...)));

        if (! is_string($value)) {
            return null;
        }

        if ($source === 'route') {
            return ['type' => 'named_route', 'route' => $value];
        }

        if ($source === 'extra_url') {
            if (str_starts_with($value, 'http')) {
                $uri = Uri::parse($value);
                $scheme = $uri?->getScheme();
                $host = $uri?->getHost();

                return ($scheme === 'http' || $scheme === 'https') && filled($host)
                    ? ['type' => 'external', 'scheme' => $scheme, 'host' => $host]
                    : ['type' => 'unrecognized_resource_override'];
            }

            if (preg_match('/\A[\w.-]+\z/', $value) !== 1) {
                return ['type' => 'unrecognized_resource_override'];
            }
        }

        // Match AdminUrl::to() without generating the URL or reading the Admin Path.
        return [
            'type' => $source === 'model' ? 'model_list' : 'admin_resource',
            'resource' => Str::plural(strtolower($value)),
        ];
    }
}
