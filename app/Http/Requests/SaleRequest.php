<?php

namespace App\Http\Requests;

use App\Models\Sale;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valida apenas o FORMATO. Preços e totais enviados pelo navegador são ignorados:
 * o SaleService recalcula tudo no servidor.
 */
class SaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sell') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))
            ->filter(fn ($i) => is_array($i) && ! empty($i['product_id']))
            ->map(fn ($i) => [
                'product_id' => $i['product_id'],
                'quantity' => Money::normalize($i['quantity'] ?? null),
            ])
            ->values()
            ->all();

        $this->merge([
            'items' => $items,
            'discount' => Money::normalize($this->input('discount')),
            'amount_received' => Money::normalize($this->input('amount_received')),
        ]);
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'string', 'max:64'],
            'payment_method' => ['required', Rule::in(array_keys(Sale::PAYMENT_METHODS))],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'amount_received' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'payment_method' => 'forma de pagamento',
            'discount' => 'desconto',
            'amount_received' => 'valor recebido',
            'items' => 'itens',
            'items.*.product_id' => 'produto',
            'items.*.quantity' => 'quantidade',
        ];
    }

    public function messages(): array
    {
        return ['items.required' => 'Adicione ao menos um item à venda.', 'items.min' => 'Adicione ao menos um item à venda.'];
    }
}
