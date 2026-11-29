<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Services\ReportService;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports)
    {
    }

    public function index(Request $request): View
    {
        [$from, $to] = $this->period($request);
        $f = $this->filters($request);

        return view('reports.index', [
            'from' => $from,
            'to' => $to,
            'f' => $f,
            'summary' => $this->reports->summary($from, $to, $f['payment_method']),
            'series' => $this->reports->salesSeries($from, $to, $f['group'], $f['payment_method']),
            'topQty' => $this->reports->productRanking($from, $to, 'qty', 'desc', 10, $f['category_id'], $f['product_id'], $f['payment_method']),
            'bottomQty' => $this->reports->productRanking($from, $to, 'qty', 'asc', 10, $f['category_id'], $f['product_id'], $f['payment_method']),
            'topRevenue' => $this->reports->productRanking($from, $to, 'revenue', 'desc', 10, $f['category_id'], $f['product_id'], $f['payment_method']),
            'critical' => $this->reports->criticalProducts($f['category_id'], $f['supplier_id']),
            'purchases' => $this->reports->purchaseHistory($from, $to, $f['supplier_id']),
            'outputs' => $this->reports->outputHistory($from, $to, $f['product_id'], $f['category_id'])->take(50),
            'cancelled' => $this->reports->cancelledSales($from, $to),
            'stockValue' => $this->reports->stockValue(),
            'categories' => Category::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'products' => Product::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** Exportação CSV (separador ";" e BOM UTF-8 para abrir corretamente no Excel em português). */
    public function export(Request $request, string $dataset): StreamedResponse
    {
        [$from, $to] = $this->period($request);
        $f = $this->filters($request);

        [$header, $rows] = match ($dataset) {
            'sales' => $this->salesCsv($from, $to, $f),
            'top-products' => $this->rankingCsv($from, $to, $f),
            'entries' => $this->entriesCsv($from, $to, $f),
            'outputs' => $this->outputsCsv($from, $to, $f),
            'low-stock' => $this->lowStockCsv($f),
            default => abort(404),
        };

        $filename = "relatorio-{$dataset}-" . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, ';');

            foreach ($rows as $row) {
                fputcsv($out, array_map([$this, 'safeCell'], $row), ';');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function period(Request $request): array
    {
        $from = $request->filled('from') ? Carbon::parse($request->query('from'))->startOfDay() : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->query('to'))->endOfDay() : now()->endOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }

    private function filters(Request $request): array
    {
        return [
            'group' => in_array($request->query('group'), ['day', 'week', 'month'], true) ? $request->query('group') : 'day',
            'payment_method' => array_key_exists((string) $request->query('payment_method'), Sale::PAYMENT_METHODS) ? $request->query('payment_method') : null,
            'category_id' => $request->filled('category_id') ? $request->integer('category_id') : null,
            'product_id' => $request->filled('product_id') ? $request->integer('product_id') : null,
            'supplier_id' => $request->filled('supplier_id') ? $request->integer('supplier_id') : null,
        ];
    }

    /** Evita injeção de fórmulas ao abrir o CSV em planilhas. */
    private function safeCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    private function dec(string|int|float|null $v): string
    {
        return str_replace('.', ',', Money::fromCents(Money::toCents($v ?? 0)));
    }

    private function salesCsv(CarbonInterface $from, CarbonInterface $to, array $f): array
    {
        $rows = Sale::query()->with('user')
            ->whereBetween('sold_at', [$from, $to])
            ->when($f['payment_method'], fn ($q) => $q->where('payment_method', $f['payment_method']))
            ->orderBy('sold_at')->get()
            ->map(fn (Sale $s) => [
                $s->number, $s->sold_at->format('d/m/Y H:i'), $s->user?->name, $s->paymentLabel(),
                $s->isCancelled() ? 'Cancelada' : 'Concluída',
                $this->dec($s->subtotal), $this->dec($s->discount), $this->dec($s->total),
            ]);

        return [['Número', 'Data', 'Operador', 'Pagamento', 'Status', 'Subtotal (R$)', 'Desconto (R$)', 'Total (R$)'], $rows];
    }

    private function rankingCsv(CarbonInterface $from, CarbonInterface $to, array $f): array
    {
        $rows = $this->reports->productRanking($from, $to, 'qty', 'desc', 1000, $f['category_id'], $f['product_id'], $f['payment_method'])
            ->map(fn ($r) => [$r->sku, $r->name, str_replace('.', ',', Money::qty($r->qty)), $this->dec($r->revenue)]);

        return [['SKU', 'Produto', 'Quantidade vendida', 'Faturamento dos itens (R$)'], $rows];
    }

    private function entriesCsv(CarbonInterface $from, CarbonInterface $to, array $f): array
    {
        $rows = $this->reports->purchaseHistory($from, $to, $f['supplier_id'])
            ->map(fn ($p) => [
                $p->number, $p->purchased_at->format('d/m/Y H:i'), $p->supplier?->name, $p->user?->name,
                $this->dec($p->subtotal), $this->dec($p->discount), $this->dec($p->total),
            ]);

        return [['Número', 'Data', 'Fornecedor', 'Responsável', 'Subtotal (R$)', 'Desconto (R$)', 'Total (R$)'], $rows];
    }

    private function outputsCsv(CarbonInterface $from, CarbonInterface $to, array $f): array
    {
        $rows = $this->reports->outputHistory($from, $to, $f['product_id'], $f['category_id'])
            ->map(fn ($m) => [
                $m->created_at->format('d/m/Y H:i'), $m->product?->sku, $m->product?->name, $m->typeLabel(),
                $m->quantity, $m->balance_after, $m->user?->name,
            ]);

        return [['Data', 'SKU', 'Produto', 'Tipo', 'Quantidade', 'Saldo posterior', 'Usuário'], $rows];
    }

    private function lowStockCsv(array $f): array
    {
        $rows = $this->reports->criticalProducts($f['category_id'], $f['supplier_id'])
            ->map(fn ($p) => [
                $p->sku, $p->name, $p->category?->name, $p->supplier?->name,
                $p->stock_quantity, $p->min_stock, $p->suggestedRestock(),
            ]);

        return [['SKU', 'Produto', 'Categoria', 'Fornecedor', 'Saldo', 'Mínimo', 'Reposição sugerida'], $rows];
    }
}
