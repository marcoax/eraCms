<?php

namespace Tests\Feature\Mcp;

use App\eraCms\Mcp\EraCmsServer;
use App\eraCms\Mcp\Tools\CapabilityListTool;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CapabilityListToolTest extends TestCase
{
    #[Test]
    public function it_lists_every_capability_with_its_configured_and_effective_value(): void
    {
        config(['eraCms.capabilities' => ['reserved-area' => false, 'store' => true, 'newsletter' => true, 'contact-form' => false, 'user-api' => true]]);

        $response = EraCmsServer::tool(CapabilityListTool::class);

        $response->assertExactStructuredContent(['capabilities' => [
            ['name' => 'reserved-area', 'env_key' => 'ERACMS_RESERVED_AREA', 'configured' => false, 'enabled' => false, 'requires' => []],
            ['name' => 'store', 'env_key' => 'ERACMS_STORE_ENABLED', 'configured' => true, 'enabled' => false, 'requires' => ['reserved-area']],
            ['name' => 'newsletter', 'env_key' => 'ERACMS_NEWSLETTER', 'configured' => true, 'enabled' => true, 'requires' => []],
            ['name' => 'contact-form', 'env_key' => 'ERACMS_CONTACT_FORM', 'configured' => false, 'enabled' => false, 'requires' => []],
            ['name' => 'user-api', 'env_key' => 'ERACMS_USER_API', 'configured' => true, 'enabled' => true, 'requires' => []],
        ]]);
    }
}
