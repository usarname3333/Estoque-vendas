<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Justificativa obrigatória para cancelar vendas e entradas. A autorização é feita na rota (can:). */
class CancelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:5', 'max:255']];
    }

    public function attributes(): array
    {
        return ['reason' => 'justificativa'];
    }
}
