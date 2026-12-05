<?php

namespace App\eraCms\Domain\Store\Controllers;

use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\Models\ShipmentMethod;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class PaymentMethodFormRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'payment_method_id' => ['required'],
            'shipping_method_id' => ['sometimes', 'bail', 'required', 'integer', $this->choosableShippingMethod(...)],
        ];

    }

    /**
     * Only a listed method its module can price for the Cart may be chosen: an unavailable one fails with its reason.
     */
    private function choosableShippingMethod(string $attribute, mixed $value, Closure $fail): void
    {
        $method = ShipmentMethod::listed()->find($value);
        if (! $method instanceof ShipmentMethod) {
            $fail('validation.exists')->translate();

            return;
        }
        $refusal = StoreHelper::getSessionCart()->shippingRateFor($method)?->refusal;
        if ($refusal !== null) {
            $fail($refusal);
        }
    }
}
