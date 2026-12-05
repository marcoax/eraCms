<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ContactModelTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_belongs_to_a_product(): void
    {
        $product = Product::factory()->create();
        $contact = Contact::factory()->create([
            'request_product_id' => $product->id,
        ]);

        $this->assertInstanceOf(Product::class, $contact->product);
        $this->assertEquals($product->id, $contact->product->id);
    }
}
