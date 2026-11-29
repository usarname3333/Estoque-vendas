<?php

namespace Tests\Feature;

use App\Exceptions\BusinessException;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\ReportService;
use App\Services\SaleService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockAndReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_adjustment_requires_reason_and_logs_audit(): void
    {
        $admin = $this->admin();
        $p = Product::factory()->withStock(5)->create();
        $stock = app(StockService::class);

        try {
            $stock->adjust($admin, $p->id, 'in', '3', 'ab');
            $this->fail('Justificativa curta deve falhar');
        } catch (BusinessException) {
            $this->assertSame('5.000', $p->fresh()->stock_quantity);
        }

        $stock->adjust($admin, $p->id, 'in', '3', 'Contagem de inventário');
        $this->assertSame('8.000', $p->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', ['type' => StockMovement::ADJUSTMENT_IN, 'reason' => 'Contagem de inventário']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'stock.adjusted']);
    }

    public function test_negative_adjustment_cannot_make_stock_negative(): void
    {
        $admin = $this->admin();
        $p = Product::factory()->withStock(2)->create();

        $this->expectException(BusinessException::class);
        app(StockService::class)->adjust($admin, $p->id, 'out', '5', 'Avaria no transporte');
    }

    public function test_low_stock_and_out_of_stock_classification(): void
    {
        Product::factory()->withStock(0)->create(['min_stock' => '5']);      // sem estoque
        Product::factory()->withStock(5)->create(['min_stock' => '5']);      // baixo (<= mínimo)
        Product::factory()->withStock(6)->create(['min_stock' => '5']);      // normal
        Product::factory()->withStock(0)->create(['min_stock' => '5', 'active' => false]); // inativo não conta

        $this->assertSame(1, Product::active()->outOfStock()->count());
        $this->assertSame(1, Product::active()->lowStock()->count());
        $this->assertSame(2, Product::active()->critical()->count());

        $this->actingAs($this->operator())->get('/estoque/alertas')->assertOk();
    }

    public function test_report_financial_rules(): void
    {
        $admin = $this->admin();
        $a = Product::factory()->withStock(100)->create(['sale_price' => '50.00', 'cost_price' => '30.00']);
        $b = Product::factory()->withStock(100)->create(['sale_price' => '10.00', 'cost_price' => '4.00']);
        $sales = app(SaleService::class);

        // Venda 1: 2xA (100) + 5xB (50) = 150, desconto 10 => 140; CMV = 60 + 20 = 80
        $sales->finalize($admin, [['product_id' => $a->id, 'quantity' => '2'], ['product_id' => $b->id, 'quantity' => '5']], 'pix', '10,00', null, (string) Str::uuid());
        // Venda 2: 1xA = 50; CMV 30
        $s2 = $sales->finalize($admin, [['product_id' => $a->id, 'quantity' => '1']], 'debit', null, null, (string) Str::uuid());
        // Venda 3 cancelada: não pode entrar em nenhum total
        $s3 = $sales->finalize($admin, [['product_id' => $b->id, 'quantity' => '10']], 'cash', null, null, (string) Str::uuid());
        $sales->cancel($s3, $admin, 'Cancelada no teste');

        $r = app(ReportService::class)->summary(now()->startOfDay(), now()->endOfDay());

        $this->assertSame(2, $r['count']);
        $this->assertSame('200.00', $r['gross']);      // 150 + 50
        $this->assertSame('10.00', $r['discounts']);
        $this->assertSame('190.00', $r['net']);        // 140 + 50
        $this->assertSame('110.00', $r['cogs']);       // 80 + 30
        $this->assertSame('80.00', $r['profit']);      // 190 - 110
        $this->assertSame('95.00', $r['average_ticket']);
        $this->assertSame(1, $r['cancelled_count']);
        $this->assertSame('100.00', $r['cancelled_total']);

        $filtered = app(ReportService::class)->summary(now()->startOfDay(), now()->endOfDay(), 'debit');
        $this->assertSame('50.00', $filtered['net']);
        $this->assertSame('20.00', $filtered['profit']);

        // estoque: A = 100-2-1 = 97 x 30 = 2910; B = 100-5-10+10 = 95 x 4 = 380
        $this->assertSame('3290.00', app(ReportService::class)->stockValue());
    }

    public function test_historical_cost_is_preserved_when_product_cost_changes(): void
    {
        $admin = $this->admin();
        $p = Product::factory()->withStock(10)->create(['sale_price' => '20.00', 'cost_price' => '8.00']);

        app(SaleService::class)->finalize($admin, [['product_id' => $p->id, 'quantity' => '2']], 'pix', null, null, (string) Str::uuid());
        $p->update(['cost_price' => '15.00']);

        $r = app(ReportService::class)->summary(now()->startOfDay(), now()->endOfDay());
        $this->assertSame('16.00', $r['cogs']);   // 2 x 8,00 (custo da época), não 2 x 15,00
        $this->assertSame('24.00', $r['profit']);
    }

    public function test_series_fills_empty_days_and_empty_state_is_zeroed(): void
    {
        $series = app(ReportService::class)->salesSeries(now()->subDays(6)->startOfDay(), now()->endOfDay());
        $this->assertCount(7, $series);
        $this->assertSame(0, $series->sum('count'));

        $summary = app(ReportService::class)->summary(now()->startOfMonth(), now()->endOfMonth());
        $this->assertSame('0.00', $summary['net']);
        $this->assertSame('0.00', $summary['profit']);
    }

    public function test_dashboard_and_reports_render_with_and_without_data(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/relatorios')->assertOk();

        $p = Product::factory()->withStock(10)->create();
        app(SaleService::class)->finalize($admin, [['product_id' => $p->id, 'quantity' => '1']], 'pix', null, null, (string) Str::uuid());

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/relatorios')->assertOk();
    }

    public function test_csv_export_works_and_is_admin_only(): void
    {
        $admin = $this->admin();
        $p = Product::factory()->withStock(10)->create(['name' => '=HYPERLINK("x")']);
        app(SaleService::class)->finalize($admin, [['product_id' => $p->id, 'quantity' => '1']], 'pix', null, null, (string) Str::uuid());

        $this->actingAs($this->operator())->get('/relatorios/exportar/sales')->assertForbidden();

        $response = $this->actingAs($admin)->get('/relatorios/exportar/top-products');
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString("'=HYPERLINK", $response->streamedContent()); // injeção de fórmula neutralizada
    }
}
