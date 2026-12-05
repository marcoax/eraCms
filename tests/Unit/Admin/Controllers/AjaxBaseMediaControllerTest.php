<?php

namespace Tests\Unit\Admin\Controllers;

use App\eraCms\Admin\Controllers\AjaxBaseMediaController;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AjaxBaseMediaControllerTest extends TestCase
{
    #[Test]
    public function a_configured_field_without_rules_uses_the_mixed_media_policy(): void
    {
        config()->set('eraCms.media.image', [
            'extensions' => ['webp'],
            'max_kilobytes' => 512,
            'max_dimension' => 800,
        ]);
        config()->set('eraCms.media.document', [
            'extensions' => ['pdf'],
            'max_kilobytes' => 1024,
        ]);

        $controller = new class extends AjaxBaseMediaController
        {
            public function __construct()
            {
                $this->fieldspec = collect(['attachment' => []]);
                $this->media = 'file';
            }

            public function fallbackRules(): array
            {
                return $this->getRules('attachment');
            }
        };

        $this->assertSame([
            'file' => [
                'required',
                'mimes:webp,pdf',
                'max:1024',
            ],
        ], $controller->fallbackRules());
    }
}
