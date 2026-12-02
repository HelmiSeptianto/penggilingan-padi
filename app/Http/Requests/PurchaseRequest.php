<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(['admin', 'operator']) ?? false;
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'purchased_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'initial_payment' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_unit_id' => ['required', 'exists:product_units,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.gross_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'items.*.tare_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'items.*.moisture_percent' => ['nullable', 'numeric', 'between:0,100'],
            'items.*.quality' => ['nullable', 'string', 'max:100'],
            'items.*.unit_price_per_kg' => ['required', 'numeric', 'min:0'],
            'action' => ['required', Rule::in(['draft', 'post'])],
        ];
    }
}
