<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimulationRunRequest extends FormRequest
{
    public function authorize()
    {
        return true; // auth middleware ensures logged-in user
    }

    public function rules()
    {
        return [
            'product_name' => 'nullable|string',
            'quantity'     => 'nullable|integer|min:1',
            'minutes'      => 'required|integer|min:10',
            'due_date'     => 'required|date',
        ];
    }
}
