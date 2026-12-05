<?php

namespace Tests\Feature\Api\V1\Developers\Requests;

use App\eraCms\Api\User\V1\Requests\ForgotPasswordRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ForgotPasswordRequestTest extends TestCase
{
    private function validate(array $data): \Illuminate\Validation\Validator
    {
        return Validator::make($data, (new ForgotPasswordRequest)->rules());
    }

    #[Test]
    public function it_passes_with_valid_email(): void
    {
        $validator = $this->validate(['email' => 'user@example.com']);

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_fails_when_email_is_missing(): void
    {
        $validator = $this->validate([]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
    }

    #[Test]
    public function it_fails_when_email_is_invalid(): void
    {
        $validator = $this->validate(['email' => 'not-an-email']);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
    }

    #[Test]
    public function it_fails_when_email_is_empty(): void
    {
        $validator = $this->validate(['email' => '']);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
    }
}
