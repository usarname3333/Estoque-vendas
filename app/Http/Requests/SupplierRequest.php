<?php

namespace App\Http\Requests;

use App\Rules\CpfCnpj;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-catalog') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $document = preg_replace('/\D/', '', (string) $this->input('document', ''));

        $this->merge([
            'document' => $document === '' ? null : $document, // armazenado somente com dígitos
            'state' => $this->filled('state') ? strtoupper((string) $this->input('state')) : null,
            'active' => $this->boolean('active', true),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'trade_name' => ['nullable', 'string', 'max:150'],
            'document' => ['nullable', new CpfCnpj(), Rule::unique('suppliers', 'document')->ignore($this->route('supplier')?->id)],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'size:2'],
            'zip_code' => ['nullable', 'string', 'max:9'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'active' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome/razão social',
            'trade_name' => 'nome fantasia',
            'document' => 'CPF/CNPJ',
            'email' => 'e-mail',
            'phone' => 'telefone',
            'address' => 'endereço',
            'city' => 'cidade',
            'state' => 'estado',
            'zip_code' => 'CEP',
            'notes' => 'observações',
        ];
    }

    public function messages(): array
    {
        return ['document.unique' => 'Já existe um fornecedor com este CPF/CNPJ.'];
    }
}
