<?php

namespace Tests\Feature\Domain\Store\Requests;

use App\eraCms\Domain\Store\Requests\DeleteWishlistItemRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DeleteWishlistItemRequestTest extends TestCase
{
    private function validate(array $data): \Illuminate\Validation\Validator
    {
        return Validator::make($data, (new DeleteWishlistItemRequest)->rules());
    }

    #[Test]
    public function it_passes_with_valid_data(): void
    {
        $validator = $this->validate(['id' => 1]);

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_fails_when_id_is_missing(): void
    {
        $validator = $this->validate([]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('id', $validator->errors()->toArray());
    }

    #[Test]
    public function it_fails_when_id_is_not_integer(): void
    {
        $validator = $this->validate(['id' => 'abc']);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('id', $validator->errors()->toArray());
    }
}
