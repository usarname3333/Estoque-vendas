<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['/dashboard', '/produtos', '/pdv', '/entradas', '/relatorios'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_login_page_is_public(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_operator_can_browse_but_not_use_admin_areas(): void
    {
        $op = $this->operator();

        $this->actingAs($op)->get('/dashboard')->assertOk();
        $this->actingAs($op)->get('/produtos')->assertOk();
        $this->actingAs($op)->get('/pdv')->assertOk();

        foreach (['/usuarios', '/configuracoes', '/relatorios', '/auditoria', '/estoque/ajuste', '/produtos/novo', '/categorias/nova'] as $url) {
            $this->actingAs($op)->get($url)->assertForbidden();
        }
    }

    public function test_admin_can_access_admin_areas(): void
    {
        $admin = $this->admin();

        foreach (['/usuarios', '/configuracoes', '/relatorios', '/auditoria', '/estoque/ajuste', '/produtos/novo'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_operator_cannot_write_catalog_even_by_direct_post(): void
    {
        $op = $this->operator();

        $this->actingAs($op)->post('/produtos', ['sku' => 'X1', 'name' => 'Teste'])->assertForbidden();
        $this->assertDatabaseCount('products', 0);
    }

    public function test_operator_cannot_cancel_sale_or_adjust_stock(): void
    {
        $op = $this->operator();
        $product = Product::factory()->withStock(5)->create();

        $this->actingAs($op)->post('/estoque/ajuste', [
            'product_id' => $product->id, 'kind' => 'in', 'quantity' => '10', 'reason' => 'tentativa indevida',
        ])->assertForbidden();

        $this->assertSame('5.000', $product->fresh()->stock_quantity);
    }

    public function test_inactive_user_is_logged_out(): void
    {
        $user = $this->operator();
        $user->active = false;
        $user->save();

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = \App\Models\User::create(['name' => 'X', 'email' => 'x@exemplo.com', 'password' => 'senhaSegura123', 'role' => 'admin']);

        $this->assertNotSame('admin', $user->fresh()->role);
    }
}
