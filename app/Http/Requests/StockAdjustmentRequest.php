<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(['admin', 'operator']) ?? false;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'exists:products,id'],
            'action' => ['required', Rule::in(['in', 'out'])],
            'quantity_kg' => ['required', 'numeric', 'min:0.001'],
            'unit_cost_per_kg' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }
}
