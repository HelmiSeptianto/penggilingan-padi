<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-master-data') ?? false;
    }

    public function rules(): array
    {
        $unitId = $this->route('unit')?->id;

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('units', 'name')->ignore($unitId)],
            'symbol' => ['required', 'string', 'max:20', Rule::unique('units', 'symbol')->ignore($unitId)],
        ];
    }
}
