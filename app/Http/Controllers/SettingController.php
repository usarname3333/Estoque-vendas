<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit', [
            'company_name' => Setting::companyName(),
            'company_document' => Setting::get('company_document'),
            'company_address' => Setting::get('company_address'),
            'max_discount' => Setting::maxOperatorDiscountPercent(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:150'],
            'company_document' => ['nullable', 'string', 'max:30'],
            'company_address' => ['nullable', 'string', 'max:255'],
            'max_discount' => ['required', 'integer', 'min:0', 'max:100'],
        ], [], [
            'company_name' => 'nome da empresa',
            'company_document' => 'CNPJ',
            'company_address' => 'endereço',
            'max_discount' => 'desconto máximo do operador',
        ]);

        Setting::put('company_name', $data['company_name']);
        Setting::put('company_document', $data['company_document'] ?? null);
        Setting::put('company_address', $data['company_address'] ?? null);
        Setting::put('max_discount_operator_percent', (string) $data['max_discount']);

        AuditLog::record($request->user(), 'settings.updated', null, ['max_discount' => $data['max_discount']]);

        return back()->with('success', 'Configurações salvas.');
    }
}
