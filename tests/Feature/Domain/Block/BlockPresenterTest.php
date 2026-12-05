<?php

namespace Tests\Feature\Domain\Block;

use App\Models\Block;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BlockPresenterTest extends TestCase
{
    /** @param array<string, mixed> $attributes */
    #[Test]
    #[DataProvider('buttonLabels')]
    public function the_button_label_prefers_the_button_title(array $attributes, string $expected): void
    {
        $block = Block::factory()->make(['title' => 'Block title', 'subtitle' => 'Block subtitle', ...$attributes]);

        $this->assertSame($expected, $block->btn_title);
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function buttonLabels(): array
    {
        return [
            'button title' => [['btn_title' => 'Read the guide'], 'Read the guide'],
            'title fallback' => [['btn_title' => null], 'Block title'],
            'subtitle fallback' => [['btn_title' => '', 'title' => ''], 'Block subtitle'],
        ];
    }
}
