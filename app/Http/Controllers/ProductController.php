<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Http\Requests\ProductRequest;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\StockService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private StockService $stock)
    {
    }

    public function index(Request $request): View
    {
        $sorts = ['name', 'sku', 'sale_price', 'cost_price', 'stock_quantity', 'created_at'];
        $sort = in_array($request->query('sort'), $sorts, true) ? $request->query('sort') : 'name';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';
        $term = trim((string) $request->query('q', ''));

        $products = Product::query()
            ->with(['category', 'supplier'])
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%")
                ->orWhere('barcode', 'like', "%{$term}%")))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->query('status') === 'active', fn ($q) => $q->active())
            ->when($request->query('status') === 'inactive', fn ($q) => $q->where('active', false))
            ->when($request->query('level') === 'low', fn ($q) => $q->lowStock())
            ->when($request->query('level') === 'out', fn ($q) => $q->outOfStock())
            ->when($request->query('level') === 'critical', fn ($q) => $q->critical())
            ->orderBy($sort, $dir)
            ->paginate(15)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    public function create(): View
    {
        return view('products.form', $this->formData(new Product(['unit' => 'un', 'active' => true])));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $initial = $data['initial_stock'] ?? null;
        unset($data['initial_stock']);

        try {
            $product = DB::transaction(function () use ($data, $initial, $request) {
                $product = Product::create($data);

                // Estoque inicial entra SEMPRE como movimentação (nunca direto no cadastro).
                if ($initial !== null && Money::toMilli($initial) > 0) {
                    $this->stock->move($product, StockMovement::ADJUSTMENT_IN, Money::toMilli($initial), $request->user(), null, 'Estoque inicial no cadastro');
                }

                AuditLog::record($request->user(), 'product.created', $product, ['sku' => $product->sku]);

                return $product;
            });
        } catch (BusinessException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('products.show', $product)->with('success', 'Produto cadastrado com sucesso.');
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'supplier']);

        return view('products.show', [
            'product' => $product,
            'movements' => $product->movements()->with('user')->latest('created_at')->latest('id')->limit(15)->get(),
        ]);
    }

    public function edit(Product $product): View
    {
        return view('products.form', $this->formData($product));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        unset($data['initial_stock']); // saldo só muda por movimentação

        $product->update($data);

        AuditLog::record($request->user(), 'product.updated', $product, ['sku' => $product->sku]);

        return redirect()->route('products.show', $product)->with('success', 'Produto atualizado.');
    }

    /** Desativação lógica: o histórico de vendas e movimentações é preservado. */
    public function toggle(Request $request, Product $product): RedirectResponse
    {
        $product->update(['active' => ! $product->active]);

        AuditLog::record($request->user(), $product->active ? 'product.activated' : 'product.deactivated', $product);

        return back()->with('success', $product->active ? 'Produto ativado.' : 'Produto desativado. O histórico foi preservado.');
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::where('active', true)->orderBy('name')->get(),
            'units' => Product::UNITS,
        ];
    }
}
