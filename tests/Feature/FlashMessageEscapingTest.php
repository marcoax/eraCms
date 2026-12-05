<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FlashMessageEscapingTest extends TestCase
{
    use RefreshDatabase;

    private const string PAYLOAD = '<script>alert("xss")</script>';

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function flashRenderSiteProvider(): array
    {
        return [
            'notification success' => ["@include('shared.notification')", 'success'],
            'notification error' => ["@include('shared.notification')", 'error'],
            'notification warning' => ["@include('shared.notification')", 'warning'],
            'notification status' => ["@include('shared.notification')", 'status'],
            'contact form' => ["@include('website.form.contact')", 'success'],
            'website password form' => ["@include('website.auth.form.password')", 'status'],
            'admin password email' => ["@include('admin.auth.email')", 'status'],
            'user validation success' => ['<x-website.users.validation-success />', 'success'],
            'store checkout flash' => ["@include('eracms_store::cart.flash')", 'message'],
        ];
    }

    #[Test]
    #[DataProvider('flashRenderSiteProvider')]
    public function a_flash_message_is_rendered_escaped(string $template, string $key): void
    {
        request()->setLaravelSession(session()->driver());
        view()->share('errors', new ViewErrorBag);
        session()->flash($key, self::PAYLOAD);

        $html = Blade::render($template);

        $this->assertStringNotContainsString(self::PAYLOAD, $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    #[Test]
    public function an_error_flashed_as_lines_renders_each_line_escaped(): void
    {
        session()->flash('error', ['These products are no longer available:', 'P-01 - '.self::PAYLOAD]);

        $html = Blade::render("@include('shared.notification')", ['errors' => new ViewErrorBag]);

        $this->assertStringContainsString('<p>These products are no longer available:</p>', $html);
        $this->assertStringContainsString('<p>P-01 - &lt;script&gt;', $html);
        $this->assertStringNotContainsString(self::PAYLOAD, $html);
    }
}
