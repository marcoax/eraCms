<?php

namespace App\eraCms\Mcp\Tools;

use App\Console\Commands\Support\ModuleBuilder\ModuleFieldType;
use App\Console\Commands\Support\ModuleBuilder\ModuleGenerator;
use App\Console\Commands\Support\ModuleBuilder\ModuleSpec;
use App\Console\Commands\Support\ModuleBuilder\ModuleSpecException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('admin_module_plan')]
#[IsReadOnly]
#[Description('Preview an Admin Section from a v1 eracms:make-module spec. Returns planned files, columns, form fields and defaults, or the validation and collision problems found.')]
class AdminModulePlanTool extends Tool
{
    public function handle(Request $request): ResponseFactory
    {
        try {
            $spec = ModuleSpec::fromArray($request->all());
            $plan = new ModuleGenerator(base_path())->plan($spec, now()->format('Y_m_d_His'));
        } catch (ModuleSpecException $exception) {
            return Response::make(Response::error($exception->getMessage()))
                ->withStructuredContent(['problems' => $exception->problems]);
        }

        return Response::structured($plan->toArray());
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'version' => $schema->integer()->enum([1])->description('Module spec version 1.')->required(),
            'entity' => $schema->string()->description('Singular model name.')->required(),
            'roles' => $schema->array()->items($schema->string())->required(),
            'labels' => $schema->object(['it' => $schema->string()->required(), 'en' => $schema->string()->required()])->required(),
            'fields' => $schema->array()->items($schema->object([
                'name' => $schema->string()->required(),
                'type' => $schema->string()->enum(ModuleFieldType::class)->required(),
                'required' => $schema->boolean(),
                'nullable' => $schema->boolean(),
                'precision' => $schema->integer(),
                'scale' => $schema->integer(),
                'model' => $schema->string(),
                'domain' => $schema->string(),
                'label' => $schema->object(['it' => $schema->string(), 'en' => $schema->string()]),
            ]))->required(),
            'section' => $schema->string()->description('Dashboard Group key.'),
            'builder' => $schema->boolean(),
            'order_by' => $schema->object(['field' => $schema->string()->required(), 'direction' => $schema->string()->enum(['asc', 'desc', 'ASC', 'DESC'])]),
        ];
    }
}
