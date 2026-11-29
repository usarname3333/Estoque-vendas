<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Http\Requests\CancelRequest;
use App\Http\Requests\SaleRequest;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\SaleService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(private SaleService $sales)
    {
    }

    public function index(Request $request): View
    {
        $sales = Sale::query()
            ->with('user')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('payment_method'), fn ($q) => $q->where('payment_method', $request->query('payment_method')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('sold_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('sold_at', '<=', $request->date('to')))
            // operador vê apenas as próprias vendas; administrador vê todas
            ->when(! $request->user()->isAdmin(), fn ($q) => $q->where('user_id', $request->user()->id))
            ->latest('sold_at')->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('sales.index', ['sales' => $sales]);
    }

    /** Tela do PDV. A chave de idempotência nasce aqui e viaja com o formulário. */
    public function create(Request $request): View
    {
        return view('sales.pos', [
            'idempotencyKey' => (string) Str::uuid(),
            'maxDiscount' => $request->user()->isAdmin() ? 100 : Setting::maxOperatorDiscountPercent(),
        ]);
    }

    /** Busca de produtos do PDV (nome, SKU ou código de barras). */
    public function search(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));

        if ($term === '') {
            return response()->json([]);
        }

        $products = Product::query()
            ->active()
            ->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%")
                ->orWhere('barcode', 'like', "%{$term}%"))
            ->orderBy('name')
            ->limit(12)
            ->get();

        return response()->json($products->map(fn (Product $p) => [
            'id' => $p->id,
            'sku' => $p->sku,
            'barcode' => $p->barcode,
            'name' => $p->name,
            'unit' => $p->unit,
            'fraction' => $p->allowsFraction(),
            'price_cents' => Money::toCents($p->sale_price),   // apenas para exibição; o servidor recalcula
            'stock_milli' => Money::toMilli($p->stock_quantity),
        ])->values());
    }

    public function store(SaleRequest $request): RedirectResponse
    {
        try {
            $sale = $this->sales->finalize(
                $request->user(),
                $request->input('items'),
                $request->input('payment_method'),
                $request->input('discount'),
                $request->input('amount_received'),
                $request->input('idempotency_key'),
            );
        } catch (BusinessException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('sales.show', $sale)->with('success', 'Venda finalizada com sucesso.');
    }

    public function show(Request $request, Sale $sale): View
    {
        $this->authorizeView($request, $sale);

        return view('sales.show', ['sale' => $sale->load(['items.product', 'user', 'canceller'])]);
    }

    public function receipt(Request $request, Sale $sale): View
    {
        $this->authorizeView($request, $sale);

        return view('sales.receipt', [
            'sale' => $sale->load(['items.product', 'user']),
            'company' => Setting::companyName(),
            'companyDocument' => Setting::get('company_document'),
            'companyAddress' => Setting::get('company_address'),
        ]);
    }

    public function cancel(CancelRequest $request, Sale $sale): RedirectResponse
    {
        try {
            $this->sales->cancel($sale, $request->user(), $request->input('reason'));
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Venda cancelada e estoque revertido.');
    }

    private function authorizeView(Request $request, Sale $sale): void
    {
        abort_unless($request->user()->isAdmin() || $sale->user_id === $request->user()->id, 403);
    }
}
