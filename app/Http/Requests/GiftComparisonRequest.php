<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GiftComparisonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'products' => ['sometimes', 'array', 'min:2', 'max:3'],
            'products.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }
}
