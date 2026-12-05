<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserAddressTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The reserved area has no address page of its own (#1154): addresses are
     * entered during checkout only. A GET falls through to the CMS page route,
     * which redirects an unknown page home; a POST matches no route for that
     * method and answers 405.
     */
    #[Test]
    public function the_reserved_area_has_no_new_address_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/users/address-new')->assertRedirect(url_locale('/'));
        $this->actingAs($user)->post('/users/address-new', ['street' => 'Via Roma'])->assertMethodNotAllowed();
        $this->assertDatabaseMissing('addresses', ['user_id' => $user->id]);
    }
}
