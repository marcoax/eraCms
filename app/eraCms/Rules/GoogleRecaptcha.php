<?php

namespace App\eraCms\Rules;

use App\eraCms\Tools\SettingHelper;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class GoogleRecaptcha implements ValidationRule
{
    public function __construct(private mixed $score = 0.5) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! SettingHelper::getOption('captcha_site')) {
            return;
        }

        if (blank($value)) {
            $fail(trans('validation.recaptcha'));

            return;
        }

        $url = 'https://www.google.com/recaptcha/api/siteverify';
        $data = [
            'secret' => SettingHelper::getOption('captcha_secret'),
            'response' => $value,
            'remoteip' => request()->getClientIp(),
        ];

        $options = [
            'http' => [
                'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                'method' => 'POST',
                'content' => http_build_query($data),
            ],
        ];
        $context = stream_context_create($options);
        $result = json_decode(file_get_contents($url, false, $context));

        if (! $this->isValidResult($result)) {
            $fail(trans('validation.recaptcha'));
        }
    }

    public function isValidResult(?object $result): bool
    {
        if (
            ! $result
            || ! $result->success
            || $result->score < $this->score
            || $result->action != request()->get('captcha_action')
        ) {
            return false;
        }

        return true;
    }
}
