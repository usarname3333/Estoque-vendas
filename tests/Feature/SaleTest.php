<?php

namespace Tests\Feature;

use App\Exceptions\BusinessException;
use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use RefreshDatabase;

    private SaleService $sales;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sales = app(SaleService::class);
    }

    private function product(string $stock = '10', string $price = '20.00', string $cost = '12.00', string $unit = 'un'): Product
    {
        return Product::factory()->withStock($stock)->create(['sale_price' => $price, 'cost_price' => $cost, 'unit' => $unit]);
    }

    private function sell($user, array $items, string $pay = 'pix', $discount = null, $received = null, ?string $key = null): Sale
    {
        return $this->sales->finalize($user, $items, $pay, $discount, $received, $key ?? (string) Str::uuid());
    }

    public function test_sale_calculates_totals_on_the_server_and_updates_stock(): void
    {
        $user = $this->admin();
        $p = $this->product('10', '19.99', '12.00');

        $sale = $this->sell($user, [['product_id' => $p->id, 'quantity' => '3']], 'pix', '5,00');

        $this->assertSame('59.97', $sale->subtotal);
        $this->assertSame('5.00', $sale->discount);
        $this->assertSame('54.97', $sale->total);
        $this->assertSame('7.000', $p->fresh()->stock_quantity);
        $this->assertDatabaseHas('sale_items', ['sale_id' => $sale->id, 'unit_price' => '19.99', 'unit_cost' => '12.00', 'cost_subtotal' => '36.00']);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $p->id, 'type' => StockMovement::SALE_OUT, 'quantity' => '-3.000', 'balance_before' => '10.000', 'balance_after' => '7.000']);
    }

    public function test_client_cannot_inject_prices(): void
    {
        $user = $this->admin();
        $p = $this->product('10', '20.00');

        $sale = $this->sell($user, [['product_id' => $p->id, 'quantity' => '1', 'unit_price' => '0.01', 'total' => '0.01']]);

        $this->assertSame('20.00', $sale->total);
    }

    public function test_insufficient_stock_is_blocked_and_nothing_changes(): void
    {
        $user = $this->admin();
        $p = $this->product('2');

        $this->expectException(InsufficientStockException::class);

        try {
            $this->sell($user, [['product_id' => $p->id, 'quantity' => '3']]);
        } finally {
            $this->assertSame('2.000', $p->fresh()->stock_quantity);
            $this->assertDatabaseCount('sales', 0);
            $this->assertDatabaseCount('sale_items', 0);
        }
    }

    public function test_duplicate_lines_of_same_product_are_summed_for_the_stock_check(): void
    {
        $user = $this->admin();
        $p = $this->product('5');

        $this->expectException(InsufficientStockException::class);
        $this->sell($user, [['product_id' => $p->id, 'quantity' => '3'], ['product_id' => $p->id, 'quantity' => '3']]);
    }

    public function test_rollback_when_a_later_item_fails(): void
    {
        $user = $this->admin();
        $ok = $this->product('10');
        $short = $this->product('1');

        try {
            $this->sell($user, [['product_id' => $ok->id, 'quantity' => '2'], ['product_id' => $short->id, 'quantity' => '5']]);
            $this->fail('Deveria falhar');
        } catch (BusinessException) {
            $this->assertSame('10.000', $ok->fresh()->stock_quantity);
            $this->assertDatabaseCount('sales', 0);
            $this->assertDatabaseCount('stock_movements', 0);
        }
    }

    public function test_same_idempotency_key_does_not_create_a_second_sale(): void
    {
        $user = $this->admin();
        $p = $this->product('10');
        $key = (string) Str::uuid();

        $first = $this->sell($user, [['product_id' => $p->id, 'quantity' => '2']], 'pix', null, null, $key);
        $second = $this->sell($user, [['product_id' => $p->id, 'quantity' => '2']], 'pix', null, null, $key);

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('sales', 1);
        $this->assertSame('8.000', $p->fresh()->stock_quantity);
    }

    public function test_cash_change_and_insufficient_cash(): void
    {
        $user = $this->admin();
        $p = $this->product('10', '20.00');

        $sale = $this->sell($user, [['product_id' => $p->id, 'quantity' => '2']], 'cash', null, '50,00');
        $this->assertSame('40.00', $sale->total);
        $this->assertSame('10.00', $sale->change_amount);

        $this->expectException(BusinessException::class);
        $this->sell($user, [['product_id' => $p->id, 'quantity' => '2']], 'cash', null, '30,00');
    }

    public function test_operator_discount_limit_is_enforced_on_server(): void
    {
        $op = $this->operator();
        $p = $this->product('10', '100.00');

        // padrão: 10% — 10,00 passa, 10,01 não
        $this->sell($op, [['product_id' => $p->id, 'quantity' => '1']], 'pix', '10,00');

        $this->expectException(BusinessException::class);
        $this->sell($op, [['product_id' => $p->id, 'quantity' => '1']], 'pix', '10,01');
    }

    public function test_admin_discount_is_limited_only_by_subtotal(): void
    {
        $admin = $this->admin();
        $p = $this->product('10', '100.00');

        $sale = $this->sell($admin, [['product_id' => $p->id, 'quantity' => '1']], 'pix', '50,00');
        $this->assertSame('50.00', $sale->total);

        $this->expectException(BusinessException::class);
        $this->sell($admin, [['product_id' => $p->id, 'quantity' => '1']], 'pix', '100,01');
    }

    public function test_fractional_quantity_only_for_fractional_units(): void
    {
        $user = $this->admin();
        $kg = $this->product('10', '8.00', '4.00', 'kg');
        $un = $this->product('10', '8.00', '4.00', 'un');

        $sale = $this->sell($user, [['product_id' => $kg->id, 'quantity' => '1,5']]);
        $this->assertSame('12.00', $sale->total);
        $this->assertSame('8.500', $kg->fresh()->stock_quantity);

        $this->expectException(BusinessException::class);
        $this->sell($user, [['product_id' => $un->id, 'quantity' => '1,5']]);
    }

    public function test_inactive_product_cannot_be_sold(): void
    {
        $user = $this->admin();
        $p = $this->product('10');
        $p->update(['active' => false]);

        $this->expectException(BusinessException::class);
        $this->sell($user, [['product_id' => $p->id, 'quantity' => '1']]);
    }

    public function test_cancel_restores_stock_once_and_is_audited(): void
    {
        $admin = $this->admin();
        $p = $this->product('10');
        $sale = $this->sell($admin, [['product_id' => $p->id, 'quantity' => '4']]);

        $this->sales->cancel($sale, $admin, 'Cliente desistiu');

        $this->assertSame('10.000', $p->fresh()->stock_quantity);
        $this->assertSame(Sale::STATUS_CANCELLED, $sale->fresh()->status);
        $this->assertDatabaseHas('stock_movements', ['type' => StockMovement::SALE_REVERSAL, 'quantity' => '4.000']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'sale.cancelled', 'subject_id' => $sale->id]);

        try {
            $this->sales->cancel($sale->fresh(), $admin, 'Outra tentativa');
            $this->fail('Não pode cancelar duas vezes');
        } catch (BusinessException) {
            $this->assertSame('10.000', $p->fresh()->stock_quantity);
        }
    }

    public function test_cancel_requires_justification_and_permission(): void
    {
        $admin = $this->admin();
        $p = $this->product('10');
        $sale = $this->sell($admin, [['product_id' => $p->id, 'quantity' => '1']]);

        $this->actingAs($this->operator())->post("/vendas/{$sale->id}/cancelar", ['reason' => 'tentando'])->assertForbidden();
        $this->actingAs($admin)->post("/vendas/{$sale->id}/cancelar", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->assertSame(Sale::STATUS_COMPLETED, $sale->fresh()->status);
    }

    public function test_http_pos_flow_and_receipt(): void
    {
        $op = $this->operator();
        $p = $this->product('10', '20.00');

        $this->actingAs($op)->post('/vendas', [
            'idempotency_key' => (string) Str::uuid(),
            'payment_method' => 'pix',
            'items' => [['product_id' => $p->id, 'quantity' => '2']],
        ])->assertRedirect();

        $sale = Sale::first();
        $this->assertSame('40.00', $sale->total);
        $this->actingAs($op)->get("/vendas/{$sale->id}/comprovante")->assertOk()->assertSee('COMPROVANTE DE VENDA');
    }

    public function test_operator_cannot_view_other_operators_sale(): void
    {
        $p = $this->product('10');
        $sale = $this->sell($this->admin(), [['product_id' => $p->id, 'quantity' => '1']]);

        $this->actingAs($this->operator())->get("/vendas/{$sale->id}")->assertForbidden();
    }

    public function test_pos_search_finds_by_name_sku_and_barcode(): void
    {
        $op = $this->operator();
        Product::factory()->withStock(3)->create(['name' => 'Café Torrado', 'sku' => 'CAF-1', 'barcode' => '7890000000017']);

        foreach (['Café', 'CAF-1', '7890000000017'] as $term) {
            $this->actingAs($op)->getJson('/pdv/produtos?q=' . urlencode($term))->assertOk()->assertJsonFragment(['sku' => 'CAF-1']);
        }
    }
}
