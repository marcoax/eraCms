<?php

namespace App\eraCms\Domain\Store\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeleteWishlistItemRequest extends FormRequest
{
    public function authorize(): true
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer'],
        ];
    }
}
