<?php

namespace App\eraCms\Mcp;

use App\eraCms\Mcp\Tools\AdminConfigCheckTool;
use App\eraCms\Mcp\Tools\AdminModulePlanTool;
use App\eraCms\Mcp\Tools\AdminSectionDescribeTool;
use App\eraCms\Mcp\Tools\AdminSectionListTool;
use App\eraCms\Mcp\Tools\CapabilityListTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('eraCms')]
#[Version('0.1.0')]
#[Instructions('Read-only tools that describe how this eraCms checkout is configured. Edit the config files they point to in the local checkout to change it.')]
class EraCmsServer extends Server
{
    protected array $tools = [
        AdminSectionListTool::class,
        AdminSectionDescribeTool::class,
        AdminConfigCheckTool::class,
        CapabilityListTool::class,
        AdminModulePlanTool::class,
    ];
}
