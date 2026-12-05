<?php

namespace Tests\Feature\Domain\Store\Requests;

use App\eraCms\Domain\Store\Requests\AddWishlistItemRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AddWishlistItemRequestTest extends TestCase
{
    private function validate(array $data): \Illuminate\Validation\Validator
    {
        return Validator::make($data, (new AddWishlistItemRequest)->rules());
    }

    #[Test]
    public function it_passes_with_valid_data(): void
    {
        $validator = $this->validate([
            'product_code' => 'ABC123',
            'quantity' => 2,
        ]);

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_fails_when_product_code_is_missing(): void
    {
        $validator = $this->validate([
            'quantity' => 2,
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('product_code', $validator->errors()->toArray());
    }

    #[Test]
    public function it_fails_when_quantity_is_missing(): void
    {
        $validator = $this->validate([
            'product_code' => 'ABC123',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('quantity', $validator->errors()->toArray());
    }

    #[Test]
    public function it_fails_when_quantity_is_not_integer(): void
    {
        $validator = $this->validate([
            'product_code' => 'ABC123',
            'quantity' => 'abc',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('quantity', $validator->errors()->toArray());
    }
}
