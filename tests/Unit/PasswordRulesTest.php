<?php

namespace Tests\Unit;

use App\eraCms\Api\User\V1\Auth\AuthUserController;
use App\eraCms\Tools\PasswordRules;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PasswordRulesTest extends TestCase
{
    /**
     * @param  array<int, string|Password>  $rules
     */
    private function validate(?string $password, array $rules): bool
    {
        return Validator::make(
            ['password' => $password, 'password_confirmation' => $password],
            ['password' => $rules]
        )->passes();
    }

    #[Test]
    public function it_accepts_a_password_meeting_the_policy(): void
    {
        $this->assertTrue($this->validate('Str0ng!Pass', PasswordRules::required()));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function weakPasswords(): array
    {
        return [
            'too short' => ['Sh0rt!a'],
            'no symbol' => ['Str0ngPassword'],
            'no upper case' => ['str0ng!pass'],
            'no lower case' => ['STR0NG!PASS'],
            'no digit' => ['Strong!Pass'],
        ];
    }

    #[Test]
    #[DataProvider('weakPasswords')]
    public function it_rejects_a_password_breaking_the_policy(string $password): void
    {
        $this->assertFalse($this->validate($password, PasswordRules::required()));
    }

    #[Test]
    public function required_rules_reject_an_empty_password(): void
    {
        $this->assertFalse($this->validate(null, PasswordRules::required()));
    }

    #[Test]
    public function legacy_api_validation_uses_the_canonical_policy_when_password_is_present(): void
    {
        $rules = (new AuthUserController)->validationRules()['password'];

        $this->assertTrue(Validator::make([], ['password' => $rules])->passes());
        $this->assertFalse($this->validate('weak', $rules));
        $this->assertTrue($this->validate('Str0ng!Pass', $rules));
    }

    #[Test]
    public function optional_rules_accept_an_empty_password(): void
    {
        $this->assertTrue($this->validate(null, PasswordRules::optional()));
    }

    #[Test]
    public function optional_rules_still_apply_the_policy_when_a_password_is_given(): void
    {
        $this->assertFalse($this->validate('weak', PasswordRules::optional()));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function passwordValidationMessages(): array
    {
        return [
            'letters' => ['letters'],
            'mixed case' => ['mixed'],
            'numbers' => ['numbers'],
            'symbols' => ['symbols'],
            'uncompromised' => ['uncompromised'],
        ];
    }

    #[Test]
    #[DataProvider('passwordValidationMessages')]
    public function password_validation_messages_are_available_in_italian_and_english(string $rule): void
    {
        $this->assertTrue(Lang::has("validation.password.{$rule}", 'it', false));
        $this->assertTrue(Lang::has("validation.password.{$rule}", 'en', false));
    }

    #[Test]
    public function the_message_states_the_minimum_length(): void
    {
        $this->assertStringNotContainsString(':min', PasswordRules::message());
        $this->assertStringContainsString((string) PasswordRules::minLength(), PasswordRules::message());
    }

    #[Test]
    public function the_message_follows_a_configured_minimum(): void
    {
        config()->set('eraCms.security.password_min_length', 14);

        $this->assertStringContainsString('14', PasswordRules::message());
    }

    #[Test]
    public function a_configured_minimum_above_the_floor_is_applied(): void
    {
        config()->set('eraCms.security.password_min_length', 12);

        $this->assertSame(12, PasswordRules::minLength());
        $this->assertFalse($this->validate('Str0ng!Pass', PasswordRules::required()));
        $this->assertTrue($this->validate('Str0ng!Password', PasswordRules::required()));
    }

    #[Test]
    public function a_configured_minimum_below_the_floor_is_ignored(): void
    {
        config()->set('eraCms.security.password_min_length', 3);

        $this->assertSame(PasswordRules::MIN_LENGTH_FLOOR, PasswordRules::minLength());
        $this->assertFalse($this->validate('A1b!', PasswordRules::required()));
    }

    #[Test]
    public function the_browser_rules_state_the_whole_policy(): void
    {
        config()->set('eraCms.security.password_min_length', 14);

        $this->assertSame(
            'minlength: 14; required: lower; required: upper; required: digit; required: special;',
            PasswordRules::browserRules()
        );
    }

    /**
     * Password::defaults() is a global slot any package may overwrite, and it
     * falls back to a length-only Password::min(8) when unset. The rules must
     * come from the policy itself so neither can weaken them silently.
     */
    #[Test]
    public function the_rules_do_not_depend_on_the_global_password_defaults(): void
    {
        Password::defaults(Password::min(1));

        $this->assertFalse($this->validate('abcdefghij', PasswordRules::required()));
        $this->assertFalse($this->validate('abcdefghij', PasswordRules::optional()));
        $this->assertStringContainsString('required: special;', PasswordRules::browserRules());
    }
}
