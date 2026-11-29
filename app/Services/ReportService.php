<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * REGRAS DE CÁLCULO (documentadas também no README)
 *
 * - Somente vendas com status "completed" entram nos valores; vendas canceladas são excluídas
 *   (e listadas à parte), então nada é contado duas vezes.
 * - Faturamento bruto  = soma de sales.subtotal   (itens, antes do desconto)
 * - Descontos          = soma de sales.discount
 * - Faturamento líquido= soma de sales.total      (bruto - descontos)
 * - CMV                = soma de sale_items.cost_subtotal (quantidade x custo HISTÓRICO gravado na venda)
 * - Lucro bruto estimado = faturamento líquido - CMV.  NÃO é lucro líquido: despesas, impostos e
 *   taxas financeiras não são controlados pelo sistema.
 * - Valor do estoque   = soma de (saldo atual x custo de referência do produto)
 */
class ReportService
{
    /** Vendas válidas no período (e, opcionalmente, por forma de pagamento). */
    private function sales(CarbonInterface $from, CarbonInterface $to, ?string $payment = null): Builder
    {
        return Sale::query()
            ->completed()
            ->whereBetween('sold_at', [$from, $to])
            ->when($payment, fn (Builder $q) => $q->where('payment_method', $payment));
    }

    /** @return array<string, string|int> valores monetários como decimais string */
    public function summary(CarbonInterface $from, CarbonInterface $to, ?string $payment = null): array
    {
        $base = $this->sales($from, $to, $payment);

        $gross = Money::toCents((clone $base)->sum('subtotal'));
        $discounts = Money::toCents((clone $base)->sum('discount'));
        $net = Money::toCents((clone $base)->sum('total'));
        $count = (clone $base)->count();

        $cogs = Money::toCents(
            SaleItem::query()
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->where('sales.status', Sale::STATUS_COMPLETED)
                ->whereBetween('sales.sold_at', [$from, $to])
                ->when($payment, fn ($q) => $q->where('sales.payment_method', $payment))
                ->sum('sale_items.cost_subtotal')
        );

        $cancelledBase = Sale::query()
            ->where('status', Sale::STATUS_CANCELLED)
            ->whereBetween('sold_at', [$from, $to])
            ->when($payment, fn (Builder $q) => $q->where('payment_method', $payment));

        return [
            'count' => $count,
            'gross' => Money::fromCents($gross),
            'discounts' => Money::fromCents($discounts),
            'net' => Money::fromCents($net),
            'cogs' => Money::fromCents($cogs),
            'profit' => Money::fromCents($net - $cogs),
            'average_ticket' => Money::fromCents($count > 0 ? intdiv($net + intdiv($count, 2), $count) : 0),
            'cancelled_count' => (clone $cancelledBase)->count(),
            'cancelled_total' => Money::fromCents(Money::toCents((clone $cancelledBase)->sum('total'))),
        ];
    }

    /**
     * Série de vendas agrupada por dia, semana ou mês.
     *
     * @return Collection<int, array{label:string, count:int, total:string}>
     */
    public function salesSeries(CarbonInterface $from, CarbonInterface $to, string $group = 'day', ?string $payment = null): Collection
    {
        $rows = $this->sales($from, $to, $payment)
            ->selectRaw('DATE(sold_at) as day, COUNT(*) as qty, SUM(total) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $buckets = [];

        if ($group === 'day') {
            // Preenche dias sem venda com zero para o gráfico não "quebrar".
            for ($d = Carbon::parse($from)->startOfDay(); $d->lte($to); $d = $d->copy()->addDay()) {
                $buckets[$d->format('Y-m-d')] = ['label' => $d->format('d/m'), 'count' => 0, 'cents' => 0];
            }
        }

        foreach ($rows as $row) {
            $date = Carbon::parse($row->day);

            [$key, $label] = match ($group) {
                'week' => [$date->copy()->startOfWeek()->format('Y-m-d'), 'Sem. ' . $date->copy()->startOfWeek()->format('d/m/Y')],
                'month' => [$date->format('Y-m'), $date->format('m/Y')],
                default => [$date->format('Y-m-d'), $date->format('d/m')],
            };

            $buckets[$key] ??= ['label' => $label, 'count' => 0, 'cents' => 0];
            $buckets[$key]['count'] += (int) $row->qty;
            $buckets[$key]['cents'] += Money::toCents($row->total);
        }

        ksort($buckets);

        return collect($buckets)->map(fn ($b) => [
            'label' => $b['label'],
            'count' => $b['count'],
            'total' => Money::fromCents($b['cents']),
        ])->values();
    }

    /**
     * Ranking de produtos vendidos no período.
     *
     * @param  'qty'|'revenue'  $by
     * @param  'desc'|'asc'  $dir
     */
    public function productRanking(
        CarbonInterface $from,
        CarbonInterface $to,
        string $by = 'qty',
        string $dir = 'desc',
        int $limit = 10,
        ?int $categoryId = null,
        ?int $productId = null,
        ?string $payment = null,
    ): Collection {
        return SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.status', Sale::STATUS_COMPLETED)
            ->whereBetween('sales.sold_at', [$from, $to])
            ->when($payment, fn ($q) => $q->where('sales.payment_method', $payment))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($productId, fn ($q) => $q->where('products.id', $productId))
            ->groupBy('sale_items.product_id', 'products.name', 'products.sku', 'products.unit')
            ->selectRaw('sale_items.product_id, products.name, products.sku, products.unit, SUM(sale_items.quantity) as qty, SUM(sale_items.subtotal) as revenue')
            ->orderBy($by === 'revenue' ? 'revenue' : 'qty', $dir === 'asc' ? 'asc' : 'desc')
            ->limit($limit)
            ->get();
    }

    /** Valor estimado do estoque = saldo x custo de referência. */
    public function stockValue(): string
    {
        $value = Product::query()
            ->selectRaw('COALESCE(SUM(stock_quantity * cost_price), 0) as v')
            ->value('v');

        return Money::fromCents(Money::toCents($value));
    }

    public function purchaseHistory(CarbonInterface $from, CarbonInterface $to, ?int $supplierId = null): Collection
    {
        return Purchase::query()
            ->with(['supplier', 'user'])
            ->where('status', Purchase::STATUS_CONFIRMED)
            ->whereBetween('purchased_at', [$from, $to])
            ->when($supplierId, fn ($q) => $q->where('supplier_id', $supplierId))
            ->orderByDesc('purchased_at')
            ->get();
    }

    /** Histórico de saídas de estoque (movimentações negativas) no período. */
    public function outputHistory(CarbonInterface $from, CarbonInterface $to, ?int $productId = null, ?int $categoryId = null): Collection
    {
        return StockMovement::query()
            ->with(['product', 'user'])
            ->where('quantity', '<', 0)
            ->whereBetween('created_at', [$from, $to])
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->when($categoryId, fn ($q) => $q->whereHas('product', fn ($p) => $p->where('category_id', $categoryId)))
            ->orderByDesc('created_at')
            ->limit(500)
            ->get();
    }

    public function cancelledSales(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Sale::query()
            ->with(['user', 'canceller'])
            ->where('status', Sale::STATUS_CANCELLED)
            ->whereBetween('sold_at', [$from, $to])
            ->orderByDesc('sold_at')
            ->get();
    }

    public function criticalProducts(?int $categoryId = null, ?int $supplierId = null): Collection
    {
        return Product::query()
            ->with(['category', 'supplier'])
            ->active()
            ->critical()
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($supplierId, fn ($q) => $q->where('supplier_id', $supplierId))
            ->orderBy('stock_quantity')
            ->orderBy('name')
            ->get();
    }
}
