<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-catalog') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['cost_price', 'sale_price', 'min_stock', 'initial_stock'] as $field) {
            if ($this->has($field)) {
                $merge[$field] = Money::normalize($this->input($field));
            }
        }

        $merge['barcode'] = $this->filled('barcode') ? trim((string) $this->input('barcode')) : null;
        $merge['active'] = $this->boolean('active', true);

        // Campo de texto livre para fornecedor: limpar espaços, supplier_id sempre null
        $supplierName = $this->filled('supplier_name') ? trim((string) $this->input('supplier_name')) : null;
        $merge['supplier_name'] = $supplierName;
        $merge['supplier_id'] = null;

        $this->merge($merge);
    }

    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'sku'          => ['required', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($product?->id)],
            'barcode'      => ['nullable', 'string', 'max:50', Rule::unique('products', 'barcode')->ignore($product?->id)],
            'name'         => ['required', 'string', 'max:150'],
            'description'  => ['nullable', 'string', 'max:2000'],
            'category_id'  => ['required', 'exists:categories,id'],
            'supplier_id'  => ['nullable', 'exists:suppliers,id'],
            'supplier_name'=> ['nullable', 'string', 'max:150'],
            'unit'         => ['required', Rule::in(array_keys(Product::UNITS))],
            'cost_price'   => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'sale_price'   => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'min_stock'    => ['required', 'numeric', 'min:0', 'max:999999999'],
            'initial_stock'=> ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'active'       => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'sku'           => 'SKU',
            'barcode'       => 'código de barras',
            'name'          => 'nome',
            'description'   => 'descrição',
            'category_id'   => 'categoria',
            'supplier_id'   => 'fornecedor',
            'supplier_name' => 'fornecedor',
            'unit'          => 'unidade',
            'cost_price'    => 'preço de custo',
            'sale_price'    => 'preço de venda',
            'min_stock'     => 'estoque mínimo',
            'initial_stock' => 'estoque inicial',
        ];
    }

    public function messages(): array
    {
        return [
            'sku.unique'     => 'Já existe um produto com este SKU.',
            'barcode.unique' => 'Já existe um produto com este código de barras.',
        ];
    }
}
