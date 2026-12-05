<?php

namespace App\eraCms\Api\Support;

use App\eraCms\Tools\ErrorCodes;
use App\eraCms\Tools\PasswordRules;
use Illuminate\Support\Facades\Validator;

trait ApiValidationTrait
{
    /**
     * @param  string  $action
     * @param  array<string, mixed>  $data
     */
    public function requestValidator($action, $data): \Illuminate\Validation\Validator
    {
        $rules = config('eraCms.api.form_validation.'.$action);

        return Validator::make($data, $rules);
    }

    /**
     * @param  array<string, array<string, mixed>>  $failedRules
     * @return array{code: mixed, description: string}
     */
    public function encodeError($failedRules): array
    {
        if (data_get($failedRules, 'email')) {
            if (data_get($failedRules['email'], 'Unique')) {
                return $errorCode = ['code' => ErrorCodes::EmailAlreadyUsed, 'description' => 'email_already_used'];
            }
            if (isset($failedRules['email']['Email'])) {
                return $errorCode = ['code' => ErrorCodes::EmailInvalidFormat, 'description' => 'email_invalid_format'];
            }
        }
        if (isset($failedRules['password'])) {
            return $errorCode = ['code' => ErrorCodes::PasswordInvalidFormat, 'description' => 'invalid_password_format'];
        }

        return ['code' => ErrorCodes::InvalidParameters, 'description' => 'invalid_parameters'];
    }

    /**
     * @return array<int, mixed>
     */
    public function passwordRules(): array
    {
        return PasswordRules::required();
    }

    /**
     * @param  \Illuminate\Validation\Validator  $validator
     */
    public function hasValidationErrors($validator): bool
    {
        if ($validator->fails()) {
            $failedRules = $validator->failed();

            $errorCode = $this->encodeError($failedRules);

            $this->addValidationError(
                $errorCode['code'],
                $errorCode['description'],
                '',
                $validator->getMessageBag()
            );

            return true;
        }

        return false;
    }
}
