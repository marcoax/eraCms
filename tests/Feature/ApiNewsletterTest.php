<?php

namespace Tests\Feature;

use App\Models\Newsletter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class ApiNewsletterTest extends TestCase
{
    use RefreshDatabase;
    use WithoutMiddleware;

    #[Test]
    public function when_user_subscribe_newsletter_the_current_locale_is_saved()
    {
        app()->setLocale('it');

        $response = $this->json('POST', 'api/newsletter', ['Accept' => 'application/json', 'email' => 'marco@test.it', 'privacy' => 1]);
        $response->assertStatus(200);

        $this->assertDatabaseHas('newsletters', [
            'email' => 'marco@test.it',
            'locale' => 'it',
        ]);
    }

    #[Test]
    public function its_not_possibile_subscribe_newsletter_with_email_is_invalid()
    {
        $response = $this->json('POST', 'api/newsletter', ['Accept' => 'application/json', 'email' => 'marcotest.it', 'privacy' => 1]);

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);

        $this->assertDatabaseMissing('newsletters', [
            'email' => 'marcotest.it',
        ]);
        $response->assertJson(['message' => 'The email must be a valid email address.']);
    }

    #[Test]
    public function its_not_possibile_subscribe_newsletter_when_is_already_present()
    {
        Newsletter::create(['email' => 'marco@test.it', 'privacy' => 1, 'locale' => 'en']);

        $response = $this->json('POST', 'api/newsletter', ['Accept' => 'application/json', 'email' => 'marco@test.it', 'privacy' => 1]);
        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
        $response->assertJsonValidationErrors('email');
    }

    #[Test]
    public function its_not_possibile_subscribe_newsletter_when_privacy_is_not_checked()
    {
        $response = $this->json('POST', 'api/newsletter', ['Accept' => 'application/json', 'email' => 'marco@test.it']);
        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
        $response->assertJsonValidationErrors('privacy');
    }
}
