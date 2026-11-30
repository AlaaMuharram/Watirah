<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExtractOrderRequest extends FormRequest
{
    public function authorize()
    {
        return true; // auth middleware ensures authentication
    }

    public function rules()
    {
        return [
            'text' => 'required|string|min:5|max:5000',
        ];
    }
}
