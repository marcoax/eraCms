<?php

namespace Tests\Feature\Admin\Requests;

use App\eraCms\Admin\Requests\SuggestFormRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SuggestFormRequestTest extends TestCase
{
    private function validate(array $data): \Illuminate\Validation\Validator
    {
        $request = new SuggestFormRequest;

        return Validator::make($data, $request->rules());
    }

    #[Test]
    public function it_passes_with_all_required_fields(): void
    {
        $validator = $this->validate([
            'q' => 'test',
            'section' => 'products',
            'field' => 'category_id',
        ]);

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_fails_when_q_is_missing(): void
    {
        $validator = $this->validate([
            'section' => 'products',
            'field' => 'category_id',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('q', $validator->errors()->toArray());
    }

    #[Test]
    public function it_fails_when_section_is_missing(): void
    {
        $validator = $this->validate([
            'q' => 'test',
            'field' => 'category_id',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('section', $validator->errors()->toArray());
    }

    #[Test]
    public function it_fails_when_field_is_missing(): void
    {
        $validator = $this->validate([
            'q' => 'test',
            'section' => 'products',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('field', $validator->errors()->toArray());
    }

    #[Test]
    public function it_fails_when_all_fields_are_missing(): void
    {
        $validator = $this->validate([]);

        $this->assertTrue($validator->fails());
        $this->assertSame(['q', 'section', 'field'], array_keys($validator->errors()->toArray()));
    }
}
