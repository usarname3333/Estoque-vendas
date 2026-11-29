<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $over = []): array
    {
        return array_merge([
            'sku' => 'ABC-1',
            'name' => 'Produto de teste',
            'category_id' => Category::factory()->create()->id,
            'unit' => 'un',
            'cost_price' => '10,50',
            'sale_price' => '19,90',
            'min_stock' => '5',
            'initial_stock' => '0',
            'active' => '1',
        ], $over);
    }

    public function test_admin_creates_product_with_brazilian_decimals(): void
    {
        $this->actingAs($this->admin())->post('/produtos', $this->payload())->assertRedirect();

        $this->assertDatabaseHas('products', ['sku' => 'ABC-1', 'cost_price' => '10.50', 'sale_price' => '19.90']);
    }

    public function test_initial_stock_creates_a_movement(): void
    {
        $this->actingAs($this->admin())->post('/produtos', $this->payload(['initial_stock' => '12']))->assertRedirect();

        $product = Product::where('sku', 'ABC-1')->first();
        $this->assertSame('12.000', $product->stock_quantity);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'balance_before' => '0.000', 'balance_after' => '12.000']);
    }

    public function test_sku_must_be_unique(): void
    {
        Product::factory()->create(['sku' => 'ABC-1']);

        $this->actingAs($this->admin())->post('/produtos', $this->payload())->assertSessionHasErrors('sku');
        $this->assertDatabaseCount('products', 1);
    }

    public function test_invalid_money_is_rejected(): void
    {
        $this->actingAs($this->admin())->post('/produtos', $this->payload(['sale_price' => 'abc']))->assertSessionHasErrors('sale_price');
    }

    public function test_edit_does_not_change_stock_balance(): void
    {
        $admin = $this->admin();
        $product = Product::factory()->withStock(7)->create(['sku' => 'ABC-1']);

        $this->actingAs($admin)->put("/produtos/{$product->id}", $this->payload(['category_id' => $product->category_id, 'initial_stock' => '999', 'name' => 'Novo nome']))
            ->assertRedirect();

        $this->assertSame('7.000', $product->fresh()->stock_quantity);
        $this->assertSame('Novo nome', $product->fresh()->name);
    }

    public function test_product_is_deactivated_not_deleted(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin())->patch("/produtos/{$product->id}/status")->assertRedirect();

        $this->assertFalse($product->fresh()->active);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_category_name_is_unique_and_used_category_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $category = Category::factory()->create(['name' => 'Bebidas']);

        $this->actingAs($admin)->post('/categorias', ['name' => 'Bebidas', 'active' => '1'])->assertSessionHasErrors('name');

        Product::factory()->create(['category_id' => $category->id]);
        $this->actingAs($admin)->delete("/categorias/{$category->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_supplier_crud_with_document_validation(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/fornecedores', ['name' => 'Fornecedor A', 'document' => '123.456.789-00', 'active' => '1'])
            ->assertSessionHasErrors('document');

        $this->actingAs($admin)->post('/fornecedores', ['name' => 'Fornecedor A', 'document' => '11.222.333/0001-81', 'state' => 'pr', 'active' => '1'])
            ->assertRedirect();

        $this->assertDatabaseHas('suppliers', ['name' => 'Fornecedor A', 'document' => '11222333000181', 'state' => 'PR']);

        $supplier = Supplier::first();
        $this->actingAs($admin)->put("/fornecedores/{$supplier->id}", ['name' => 'Fornecedor B', 'document' => '11222333000181', 'active' => '1'])->assertRedirect();
        $this->assertSame('Fornecedor B', $supplier->fresh()->name);
    }

    public function test_product_can_be_created_with_free_text_supplier(): void
    {
        $this->actingAs($this->admin())
            ->post('/produtos', $this->payload(['supplier_name' => 'Distribuidora Silva']))
            ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'sku'           => 'ABC-1',
            'supplier_name' => 'Distribuidora Silva',
            'supplier_id'   => null,
        ]);
    }

    public function test_product_can_be_created_without_supplier(): void
    {
        $this->actingAs($this->admin())
            ->post('/produtos', $this->payload())
            ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'sku'           => 'ABC-1',
            'supplier_name' => null,
            'supplier_id'   => null,
        ]);
    }

    public function test_product_supplier_name_can_be_edited(): void
    {
        $admin   = $this->admin();
        $product = Product::factory()->create(['sku' => 'ABC-1']);

        $this->actingAs($admin)
            ->put("/produtos/{$product->id}", $this->payload([
                'category_id'   => $product->category_id,
                'supplier_name' => 'Novo Fornecedor Ltda',
            ]))
            ->assertRedirect();

        $this->assertSame('Novo Fornecedor Ltda', $product->fresh()->supplier_name);
        $this->assertNull($product->fresh()->supplier_id);
    }

    public function test_product_supplier_name_persists_after_update(): void
    {
        $admin   = $this->admin();
        $product = Product::factory()->create(['sku' => 'ABC-1', 'supplier_name' => 'Fornecedor Original']);

        // Editar nome do produto sem alterar o fornecedor
        $this->actingAs($admin)
            ->put("/produtos/{$product->id}", $this->payload([
                'category_id'   => $product->category_id,
                'name'          => 'Produto Editado',
                'supplier_name' => 'Fornecedor Original',
            ]))
            ->assertRedirect();

        $this->assertSame('Fornecedor Original', $product->fresh()->supplier_name);
        $this->assertSame('Produto Editado', $product->fresh()->name);
    }

    public function test_product_search_by_name_sku_and_barcode(): void
    {
        Product::factory()->create(['name' => 'Leite Integral', 'sku' => 'LEI-1', 'barcode' => '7891234567895']);
        Product::factory()->create(['name' => 'Pão', 'sku' => 'PAO-1']);

        $admin = $this->admin();
        $this->actingAs($admin)->get('/produtos?q=Leite')->assertSee('Leite Integral')->assertDontSee('PAO-1');
        $this->actingAs($admin)->get('/produtos?q=PAO-1')->assertSee('Pão')->assertDontSee('LEI-1');
        $this->actingAs($admin)->get('/produtos?q=7891234567895')->assertSee('Leite Integral');
    }
}
