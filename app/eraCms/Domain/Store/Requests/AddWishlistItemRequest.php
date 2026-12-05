<?php

namespace App\eraCms\Domain\Store\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddWishlistItemRequest extends FormRequest
{
    public function authorize(): true
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_code' => ['required'],
            'quantity' => ['required', 'integer'],
        ];
    }
}
