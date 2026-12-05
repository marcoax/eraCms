<?php

namespace Tests\Unit\Cart;

use App\eraCms\Domain\Store\Cart\CheckoutStep;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CheckoutStepTest extends TestCase
{
    /**
     * @return array<string, array{CheckoutStep, string}>
     */
    public static function stepsWithPage(): array
    {
        return [
            'address' => [CheckoutStep::Address, 'address'],
            'payment' => [CheckoutStep::Payment, 'payment'],
            'summary' => [CheckoutStep::Summary, 'resume'],
        ];
    }

    #[Test]
    #[DataProvider('stepsWithPage')]
    public function it_returns_the_cart_url_segment_of_a_step_with_a_page(CheckoutStep $step, string $segment): void
    {
        $this->assertSame($segment, $step->segment());
    }

    #[Test]
    public function it_rejects_a_url_segment_for_placement(): void
    {
        $this->expectException(LogicException::class);

        CheckoutStep::Placement->segment();
    }
}
