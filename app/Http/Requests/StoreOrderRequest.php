<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize()
    {
        return true; // auth middleware ensures authenticated user
    }

    public function rules()
    {
        return [
            'customer_name'   => 'required|string|max:200',
            'customer_phone'  => 'nullable|string|max:50',
            'product_name'    => 'required|string|max:200',
            'quantity'        => 'required|integer|min:1',
            'received_date'   => 'required|date',
            'due_date'        => 'required|date|after_or_equal:received_date',
            'duration_mode'   => 'required|in:auto,manual',
            'unit_duration'   => 'nullable|integer|min:1',
            'estimated_duration' => 'nullable|integer|min:1',
            'description'     => 'nullable|string|max:1000',
            'notes'           => 'nullable|string|max:1000',
        ];
    }
}
