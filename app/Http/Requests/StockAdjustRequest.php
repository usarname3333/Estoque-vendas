<?php

namespace App\Http\Requests;

use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockAdjustRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('adjust-stock') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['quantity' => Money::normalize($this->input('quantity'))]);
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'exists:products,id'],
            'kind' => ['required', Rule::in(['in', 'out', 'return'])],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['product_id' => 'produto', 'kind' => 'tipo', 'quantity' => 'quantidade', 'reason' => 'justificativa'];
    }
}
