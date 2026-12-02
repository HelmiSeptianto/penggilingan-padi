<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductionBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(['admin', 'operator']) ?? false;
    }

    public function rules(): array
    {
        return [
            'produced_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'inputs' => ['required', 'array', 'min:1'],
            'inputs.*.product_id' => ['required', 'exists:products,id'],
            'inputs.*.quantity_kg' => ['required', 'numeric', 'min:0.001'],
            'outputs' => ['required', 'array', 'min:1'],
            'outputs.*.product_id' => ['required', 'exists:products,id'],
            'outputs.*.quantity_kg' => ['required', 'numeric', 'min:0.001'],
            'outputs.*.estimated_sale_price_per_kg' => ['required', 'numeric', 'min:0'],
            'costs' => ['nullable', 'array'],
            'costs.*.category' => ['required', 'string', 'max:100'],
            'costs.*.amount' => ['required', 'numeric', 'min:0'],
            'action' => ['required', Rule::in(['draft', 'post'])],
        ];
    }
}
