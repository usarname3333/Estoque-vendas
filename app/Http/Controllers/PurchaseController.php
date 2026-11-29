<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Http\Requests\CancelRequest;
use App\Http\Requests\PurchaseRequest;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function __construct(private PurchaseService $purchases)
    {
    }

    public function index(Request $request): View
    {
        $purchases = Purchase::query()
            ->with(['supplier', 'user'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('supplier_id'), fn ($q) => $q->where('supplier_id', $request->integer('supplier_id')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('purchased_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('purchased_at', '<=', $request->date('to')))
            ->latest('purchased_at')->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('purchases.index', [
            'purchases' => $purchases,
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('purchases.create', [
            'suppliers' => Supplier::where('active', true)->orderBy('name')->get(),
            'products' => Product::active()->orderBy('name')->get(['id', 'sku', 'name', 'unit', 'cost_price']),
        ]);
    }

    public function store(PurchaseRequest $request): RedirectResponse
    {
        try {
            $purchase = $this->purchases->create(
                $request->user(),
                (int) $request->input('supplier_id'),
                $request->input('items'),
                $request->input('discount'),
                $request->input('notes'),
                $request->boolean('confirm'),
            );
        } catch (BusinessException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('purchases.show', $purchase)->with(
            'success',
            $purchase->status === Purchase::STATUS_CONFIRMED
                ? 'Entrada confirmada e estoque atualizado.'
                : 'Entrada salva como rascunho. O estoque só muda após a confirmação.'
        );
    }

    public function show(Purchase $purchase): View
    {
        return view('purchases.show', [
            'purchase' => $purchase->load(['items.product', 'supplier', 'user']),
        ]);
    }

    public function confirm(Request $request, Purchase $purchase): RedirectResponse
    {
        try {
            $this->purchases->confirm($purchase, $request->user());
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Entrada confirmada e estoque atualizado.');
    }

    public function cancel(CancelRequest $request, Purchase $purchase): RedirectResponse
    {
        try {
            $this->purchases->cancel($purchase, $request->user(), $request->input('reason'));
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Entrada cancelada.');
    }
}
