<?php

namespace App\Http\Requests;

use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

class PurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('receive-stock') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))
            ->filter(fn ($i) => is_array($i) && ! empty($i['product_id']))
            ->map(fn ($i) => [
                'product_id' => $i['product_id'],
                'quantity' => Money::normalize($i['quantity'] ?? null),
                'unit_cost' => Money::normalize($i['unit_cost'] ?? null),
            ])
            ->values()
            ->all();

        $this->merge([
            'items' => $items,
            'discount' => Money::normalize($this->input('discount')),
            'confirm' => $this->boolean('confirm'),
        ]);
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'confirm' => ['boolean'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'supplier_id' => 'fornecedor',
            'discount' => 'desconto',
            'notes' => 'observações',
            'items' => 'itens',
            'items.*.product_id' => 'produto',
            'items.*.quantity' => 'quantidade',
            'items.*.unit_cost' => 'custo unitário',
        ];
    }

    public function messages(): array
    {
        return ['items.required' => 'Adicione ao menos um produto à entrada.', 'items.min' => 'Adicione ao menos um produto à entrada.'];
    }
}
