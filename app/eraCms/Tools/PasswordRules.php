<?php

namespace App\eraCms\Tools;

use Illuminate\Validation\Rules\Password;

/**
 * The single definition of the Password Policy.
 *
 * Every password set anywhere in eraCms is validated through this class.
 */
class PasswordRules
{
    public const int MIN_LENGTH_FLOOR = 8;

    public static function policy(): Password
    {
        $rule = Password::min(self::minLength())
            ->letters()
            ->mixedCase()
            ->numbers()
            ->symbols();

        return app()->isProduction() ? $rule->uncompromised() : $rule;
    }

    public static function minLength(): int
    {
        return max(
            self::MIN_LENGTH_FLOOR,
            (int) config('eraCms.security.password_min_length')
        );
    }

    public static function message(): string
    {
        return trans('website.message.password', ['min' => self::minLength()]);
    }

    public static function browserRules(): string
    {
        return self::policy()->toPasswordRulesString();
    }

    /**
     * @return array<int, string|Password>
     */
    public static function required(): array
    {
        return ['required', 'string', 'confirmed', self::policy()];
    }

    /**
     * @return array<int, string|Password>
     */
    public static function optional(): array
    {
        return ['nullable', 'confirmed', self::policy()];
    }
}
