<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'required|string|max:150',
            'store_name' => 'required|string|max:200',
            'email' => 'required|email|max:191|unique:users,email',
            'phone' => 'required|string|max:30|unique:users,phone|unique:stores,phone',
            'password' => 'required|string|min:6|confirmed',
        ];
    }
}
