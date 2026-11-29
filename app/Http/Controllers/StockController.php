<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Http\Requests\StockAdjustRequest;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockController extends Controller
{
    public function __construct(private StockService $stock)
    {
    }

    /** Histórico completo de movimentações com filtros. */
    public function movements(Request $request): View
    {
        $movements = StockMovement::query()
            ->with(['product', 'user', 'reference'])
            ->when($request->filled('product_id'), fn ($q) => $q->where('product_id', $request->integer('product_id')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->query('type')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('to')))
            ->latest('created_at')->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('stock.movements', [
            'movements' => $movements,
            'products' => Product::orderBy('name')->get(['id', 'sku', 'name']),
        ]);
    }

    public function alerts(Request $request): View
    {
        $view = $request->query('view', 'critical'); // critical | low | out

        $products = Product::query()
            ->with(['category', 'supplier'])
            ->active()
            ->when($view === 'low', fn ($q) => $q->lowStock())
            ->when($view === 'out', fn ($q) => $q->outOfStock())
            ->when(! in_array($view, ['low', 'out'], true), fn ($q) => $q->critical())
            ->orderBy('stock_quantity')->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('stock.alerts', [
            'products' => $products,
            'view' => $view,
            'lowCount' => Product::active()->lowStock()->count(),
            'outCount' => Product::active()->outOfStock()->count(),
        ]);
    }

    public function adjustForm(Request $request): View
    {
        return view('stock.adjust', [
            'products' => Product::orderBy('name')->get(['id', 'sku', 'name', 'unit', 'stock_quantity']),
            'selected' => $request->query('product_id'),
        ]);
    }

    public function adjust(StockAdjustRequest $request): RedirectResponse
    {
        try {
            $this->stock->adjust(
                $request->user(),
                (int) $request->input('product_id'),
                $request->input('kind'),
                $request->input('quantity'),
                $request->input('reason'),
            );
        } catch (BusinessException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('stock.movements')->with('success', 'Ajuste registrado.');
    }
}
