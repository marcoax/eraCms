<?php

namespace Tests\Feature\Api;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CorsOriginsTest extends TestCase
{
    #[Test]
    public function an_origin_that_is_not_configured_gets_no_cors_grant(): void
    {
        $this->withHeaders(['Origin' => 'https://evil.example.com', 'Access-Control-Request-Method' => 'GET'])
            ->options('/api/v1/news')
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    #[Test]
    public function a_configured_origin_is_granted_only_the_methods_the_api_uses(): void
    {
        config()->set('cors.allowed_origins', ['https://shop.example.com']);

        $this->withHeaders(['Origin' => 'https://shop.example.com', 'Access-Control-Request-Method' => 'PATCH'])
            ->options('/api/v1/news')
            ->assertHeader('Access-Control-Allow-Origin', 'https://shop.example.com')
            ->assertHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE');
    }

    #[Test]
    public function the_admin_api_gets_no_cors_grant_even_for_a_configured_origin(): void
    {
        config()->set('cors.allowed_origins', ['https://shop.example.com']);

        $this->withHeaders(['Origin' => 'https://shop.example.com', 'Access-Control-Request-Method' => 'GET'])
            ->options('/api/admin/v1/sections')
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }
}
