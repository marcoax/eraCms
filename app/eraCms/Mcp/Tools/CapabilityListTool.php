<?php

namespace App\eraCms\Mcp\Tools;

use App\eraCms\Domain\Website\Capability;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('capability_list')]
#[IsReadOnly]
#[Description('List the website Capabilities configured in config/eraCms/capabilities.php. Each Capability reports its name, its .env key, its configured value, its effective value and the Capabilities it requires: a Capability is effectively off whenever one it requires is off, whatever its own switch says.')]
class CapabilityListTool extends Tool
{
    public function handle(Request $request): ResponseFactory
    {
        return Response::structured(['capabilities' => array_map(fn (Capability $capability): array => [
            'name' => $capability->value,
            'env_key' => $capability->envKey(),
            'configured' => $capability->configured(),
            'enabled' => $capability->enabled(),
            'requires' => array_map(fn (Capability $required): string => $required->value, $capability->requires()),
        ], Capability::cases())]);
    }

    /**
     * @return array<string, never>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
