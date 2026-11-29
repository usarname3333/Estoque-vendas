<?php

namespace Tests\Feature;

use App\Exceptions\BusinessException;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\PurchaseService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    private PurchaseService $purchases;

    protected function setUp(): void
    {
        parent::setUp();
        $this->purchases = app(PurchaseService::class);
    }

    public function test_draft_does_not_change_stock(): void
    {
        $user = $this->operator();
        $product = Product::factory()->create();
        $supplier = Supplier::factory()->create();

        $purchase = $this->purchases->create($user, $supplier->id, [['product_id' => $product->id, 'quantity' => '10', 'unit_cost' => '4,00']]);

        $this->assertSame(Purchase::STATUS_DRAFT, $purchase->status);
        $this->assertSame('0.000', $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_confirmation_updates_stock_creates_movement_and_keeps_historical_cost(): void
    {
        $user = $this->operator();
        $product = Product::factory()->create(['cost_price' => '1.00']);
        $supplier = Supplier::factory()->create();

        $purchase = $this->purchases->create($user, $supplier->id, [['product_id' => $product->id, 'quantity' => '10', 'unit_cost' => '4,50']], '5,00', null, true);

        $this->assertSame(Purchase::STATUS_CONFIRMED, $purchase->status);
        $this->assertSame('40.00', $purchase->total);  // 45,00 - 5,00
        $this->assertSame('10.000', $product->fresh()->stock_quantity);
        $this->assertSame('4.50', $product->fresh()->cost_price);
        $this->assertDatabaseHas('purchase_items', ['purchase_id' => $purchase->id, 'unit_cost' => '4.50']);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id, 'type' => StockMovement::PURCHASE_IN, 'quantity' => '10.000',
            'balance_before' => '0.000', 'balance_after' => '10.000', 'reference_id' => $purchase->id,
        ]);
    }

    public function test_cannot_confirm_twice(): void
    {
        $user = $this->operator();
        $product = Product::factory()->create();
        $purchase = $this->purchases->create($user, Supplier::factory()->create()->id, [['product_id' => $product->id, 'quantity' => '10', 'unit_cost' => '2']], null, null, true);

        $this->expectException(BusinessException::class);

        try {
            $this->purchases->confirm($purchase, $user);
        } finally {
            $this->assertSame('10.000', $product->fresh()->stock_quantity);
            $this->assertDatabaseCount('stock_movements', 1);
        }
    }

    public function test_failure_rolls_back_everything(): void
    {
        $user = $this->operator();
        $good = Product::factory()->create();

        try {
            // segundo item inválido (quantidade zero) deve desfazer o cabeçalho e o primeiro item
            $this->purchases->create($user, Supplier::factory()->create()->id, [
                ['product_id' => $good->id, 'quantity' => '5', 'unit_cost' => '2'],
                ['product_id' => $good->id, 'quantity' => '0', 'unit_cost' => '2'],
            ], null, null, true);
            $this->fail('Deveria lançar exceção');
        } catch (BusinessException) {
            $this->assertDatabaseCount('purchases', 0);
            $this->assertDatabaseCount('purchase_items', 0);
            $this->assertDatabaseCount('stock_movements', 0);
            $this->assertSame('0.000', $good->fresh()->stock_quantity);
        }
    }

    public function test_cancel_confirmed_reverses_stock_once(): void
    {
        $user = $this->admin();
        $product = Product::factory()->create();
        $purchase = $this->purchases->create($user, Supplier::factory()->create()->id, [['product_id' => $product->id, 'quantity' => '10', 'unit_cost' => '2']], null, null, true);

        $this->purchases->cancel($purchase, $user, 'Erro de lançamento');

        $this->assertSame('0.000', $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', ['type' => StockMovement::PURCHASE_REVERSAL, 'quantity' => '-10.000']);
        $this->assertSame(Purchase::STATUS_CANCELLED, $purchase->fresh()->status);

        $this->expectException(BusinessException::class);
        $this->purchases->cancel($purchase->fresh(), $user, 'Segunda tentativa');
    }

    public function test_cancel_is_blocked_when_reversal_would_make_stock_negative(): void
    {
        $user = $this->admin();
        $product = Product::factory()->create(['sale_price' => '10.00']);
        $purchase = $this->purchases->create($user, Supplier::factory()->create()->id, [['product_id' => $product->id, 'quantity' => '10', 'unit_cost' => '2']], null, null, true);

        // vende 8 unidades: sobram 2, e a reversão pediria -10
        app(SaleService::class)->finalize($user, [['product_id' => $product->id, 'quantity' => '8']], 'pix', null, null, (string) Str::uuid());

        try {
            $this->purchases->cancel($purchase, $user, 'Cancelar entrada');
            $this->fail('Deveria bloquear');
        } catch (BusinessException $e) {
            $this->assertStringContainsString('negativo', $e->getMessage());
        }

        $this->assertSame('2.000', $product->fresh()->stock_quantity);
        $this->assertSame(Purchase::STATUS_CONFIRMED, $purchase->fresh()->status);
    }

    public function test_cancel_draft_does_not_touch_stock(): void
    {
        $user = $this->admin();
        $product = Product::factory()->create();
        $purchase = $this->purchases->create($user, Supplier::factory()->create()->id, [['product_id' => $product->id, 'quantity' => '3', 'unit_cost' => '2']]);

        $this->purchases->cancel($purchase, $user, 'Rascunho descartado');

        $this->assertSame('0.000', $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_http_flow_store_confirm_and_cancel_permissions(): void
    {
        $op = $this->operator();
        $product = Product::factory()->create();
        $supplier = Supplier::factory()->create();

        $this->actingAs($op)->post('/entradas', [
            'supplier_id' => $supplier->id,
            'items' => [['product_id' => $product->id, 'quantity' => '4', 'unit_cost' => '3,00']],
            'confirm' => '1',
        ])->assertRedirect();

        $purchase = Purchase::first();
        $this->assertSame('4.000', $product->fresh()->stock_quantity);

        // operador não cancela
        $this->actingAs($op)->post("/entradas/{$purchase->id}/cancelar", ['reason' => 'tentativa'])->assertForbidden();
        // admin cancela
        $this->actingAs($this->admin())->post("/entradas/{$purchase->id}/cancelar", ['reason' => 'lançamento errado'])->assertRedirect();
        $this->assertSame('0.000', $product->fresh()->stock_quantity);
    }

    public function test_requires_at_least_one_item(): void
    {
        $this->actingAs($this->operator())->post('/entradas', ['supplier_id' => Supplier::factory()->create()->id, 'items' => []])
            ->assertSessionHasErrors('items');
    }
}
