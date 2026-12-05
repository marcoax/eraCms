<?php

namespace Tests\Unit;

use App\Models\Address;
use App\Models\Country;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AddressTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function address_label_when_title_is_provided()
    {
        $address = Address::factory()->create(['title' => 'primary address', 'country_id' => 1, 'user_id' => 1]);
        $this->assertEquals('primary address', $address->label);
    }

    #[Test]
    public function get_address_label_when_title_is_empty()
    {
        $user = User::factory()->create();
        $country = Country::firstOrCreate(['name' => 'Italy', 'iso_code' => 'it']);
        $address = Address::factory()->create(['title' => '', 'country_id' => $country->id, 'user_id' => $user->id]);
        $this->assertStringContainsStringIgnoringCase($address->zip_code, $address->label);
    }
}
