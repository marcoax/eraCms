<?php

namespace Tests\Unit\Rules;

use App\eraCms\Rules\GoogleRecaptcha;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GoogleRecaptchaRuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::store('file')->flush();
    }

    protected function tearDown(): void
    {
        Cache::store('file')->flush();

        parent::tearDown();
    }

    #[Test]
    public function recaptcha_alias_rejects_a_missing_token_when_captcha_is_enabled(): void
    {
        Setting::query()->create([
            'domain' => 'captcha',
            'key' => 'captcha_site',
            'value' => 1,
        ]);

        $validator = Validator::make([], [
            'captcha_token' => ['recaptcha'],
        ]);

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('captcha_token'));
    }

    #[Test]
    public function recaptcha_alias_rejects_an_empty_token_when_captcha_is_enabled(): void
    {
        Setting::query()->create([
            'domain' => 'captcha',
            'key' => 'captcha_site',
            'value' => 1,
        ]);

        $validator = Validator::make(['captcha_token' => ''], [
            'captcha_token' => ['recaptcha'],
        ]);

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('captcha_token'));
    }

    #[Test]
    public function recaptcha_alias_accepts_a_missing_token_when_captcha_is_disabled(): void
    {
        $validator = Validator::make([], [
            'captcha_token' => ['recaptcha'],
        ]);

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_passes_when_captcha_is_not_configured(): void
    {
        $rule = new GoogleRecaptcha;
        $failed = false;

        $rule->validate('recaptcha', 'token', function () use (&$failed): void {
            $failed = true;
        });

        $this->assertFalse($failed);
    }

    #[Test]
    public function is_valid_result_returns_true_for_valid_response(): void
    {
        $this->app->instance('request', Request::create('/', 'POST', [
            'captcha_action' => 'submit',
        ]));

        $rule = new GoogleRecaptcha(0.5);

        $result = (object) [
            'success' => true,
            'score' => 0.9,
            'action' => 'submit',
        ];

        $this->assertTrue($rule->isValidResult($result));
    }

    #[Test]
    public function is_valid_result_returns_false_for_null_result(): void
    {
        $rule = new GoogleRecaptcha;

        $this->assertFalse($rule->isValidResult(null));
    }

    #[Test]
    public function is_valid_result_returns_false_when_not_successful(): void
    {
        $rule = new GoogleRecaptcha;

        $result = (object) [
            'success' => false,
            'score' => 0.9,
            'action' => 'submit',
        ];

        $this->assertFalse($rule->isValidResult($result));
    }

    #[Test]
    public function is_valid_result_returns_false_when_score_below_threshold(): void
    {
        $this->app->instance('request', Request::create('/', 'POST', [
            'captcha_action' => 'submit',
        ]));

        $rule = new GoogleRecaptcha(0.6);

        $result = (object) [
            'success' => true,
            'score' => 0.59,
            'action' => 'submit',
        ];

        $this->assertFalse($rule->isValidResult($result));
    }

    #[Test]
    public function is_valid_result_returns_false_when_action_mismatch(): void
    {
        $this->app->instance('request', Request::create('/', 'POST', [
            'captcha_action' => 'submit',
        ]));

        $rule = new GoogleRecaptcha;

        $result = (object) [
            'success' => true,
            'score' => 0.9,
            'action' => 'login',
        ];

        $this->assertFalse($rule->isValidResult($result));
    }
}
