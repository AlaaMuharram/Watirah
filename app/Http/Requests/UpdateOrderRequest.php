<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'customer_name'   => 'required|string|max:200',
            'customer_phone'  => 'nullable|string|max:50',
            'product_name'    => 'required|string|max:200',
            'quantity'        => 'required|integer|min:1|max:10000',
            'received_date'   => 'required|date',
            'due_date'        => 'required|date|after_or_equal:received_date',
            'status'          => 'required|in:new,waiting,in_progress,completed,late',
            'description'     => 'nullable|string|max:1000',
            'notes'           => 'nullable|string|max:1000',
        ];
    }
}
