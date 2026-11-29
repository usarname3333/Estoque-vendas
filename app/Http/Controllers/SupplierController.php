<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplierRequest;
use App\Models\AuditLog;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));
        $digits = preg_replace('/\D/', '', $term);

        $suppliers = Supplier::query()
            ->withCount('products')
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('trade_name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->when($digits !== '', fn ($d) => $d->orWhere('document', 'like', "%{$digits}%"))))
            ->when($request->query('status') === 'active', fn ($q) => $q->where('active', true))
            ->when($request->query('status') === 'inactive', fn ($q) => $q->where('active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('suppliers.index', ['suppliers' => $suppliers]);
    }

    public function create(): View
    {
        return view('suppliers.form', ['supplier' => new Supplier(['active' => true])]);
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        $supplier = Supplier::create($request->validated());

        AuditLog::record($request->user(), 'supplier.created', $supplier, ['name' => $supplier->name]);

        return redirect()->route('suppliers.show', $supplier)->with('success', 'Fornecedor cadastrado.');
    }

    public function show(Supplier $supplier): View
    {
        return view('suppliers.show', [
            'supplier' => $supplier,
            'products' => $supplier->products()->orderBy('name')->get(),
            'purchases' => $supplier->purchases()->with('user')->latest('purchased_at')->limit(20)->get(),
        ]);
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.form', ['supplier' => $supplier]);
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validated());

        AuditLog::record($request->user(), 'supplier.updated', $supplier, ['name' => $supplier->name]);

        return redirect()->route('suppliers.show', $supplier)->with('success', 'Fornecedor atualizado.');
    }

    /** Desativação lógica: o histórico de entradas é mantido. */
    public function toggle(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update(['active' => ! $supplier->active]);

        AuditLog::record($request->user(), $supplier->active ? 'supplier.activated' : 'supplier.deactivated', $supplier);

        return back()->with('success', $supplier->active ? 'Fornecedor ativado.' : 'Fornecedor desativado. O histórico foi mantido.');
    }
}
