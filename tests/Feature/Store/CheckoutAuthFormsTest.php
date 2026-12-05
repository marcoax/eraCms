<?php

namespace Tests\Feature\Store;

use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Tests\TestCase;

class CheckoutAuthFormsTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_checkout_auth_label_points_to_its_own_form_control(): void
    {
        $this->setStoreStatus();
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
        $response = $this->get(route('store.cart.login'))->assertOk();
        $page = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $forms = $page->querySelectorAll('.checkout-auth form');

        $this->assertCount(2, $forms);
        foreach ($forms as $form) {
            foreach (['email', 'password'] as $name) {
                $field = $form->querySelector('[name="'.$name.'"]');
                $this->assertNotNull($field);
                $id = $field->getAttribute('id');
                $this->assertNotEmpty($id);
                $this->assertCount(1, $page->querySelectorAll('[id="'.$id.'"]'));
                $this->assertNotNull($form->querySelector('label[for="'.$id.'"]'));
            }
        }
    }
}
