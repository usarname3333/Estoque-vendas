<?php

namespace Database\Seeders;

use App\Exceptions\BusinessException;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\SaleService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Dados fictícios para demonstração. Tudo é criado pelos MESMOS serviços usados pelo sistema,
 * então saldos, movimentações e relatórios ficam consistentes entre si.
 *
 * Uso: php artisan db:seed --class=DemoDataSeeder   (requer o DatabaseSeeder rodado antes)
 */
class DemoDataSeeder extends Seeder
{
    public function run(PurchaseService $purchases, SaleService $sales): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();
        $operator = User::where('role', User::ROLE_OPERATOR)->first() ?? $admin;

        if (! $admin) {
            $this->command?->error('Rode o DatabaseSeeder antes (php artisan db:seed).');

            return;
        }

        if (Product::exists()) {
            $this->command?->warn('Já existem produtos; dados de demonstração não foram recriados.');

            return;
        }

        $suppliers = collect([
            ['Distribuidora Oeste Ltda', 'Oeste Atacado', '(45) 3254-1000'],
            ['Alimentos do Vale S.A.', 'Vale Alimentos', '(45) 3254-2000'],
            ['Limpa Mais Comércio', 'Limpa Mais', '(45) 3254-3000'],
            ['Papelaria Central', 'Central Papéis', '(45) 3254-4000'],
            ['Hortifruti Rondon', 'Rondon Verde', '(45) 3254-5000'],
            ['Bebidas do Sul', 'Sul Bebidas', '(45) 3254-6000'],
        ])->map(fn ($s) => Supplier::create([
            'name' => $s[0], 'trade_name' => $s[1], 'phone' => $s[2],
            'email' => Str::slug($s[1]) . '@exemplo.com', 'city' => 'Marechal Cândido Rondon', 'state' => 'PR', 'active' => true,
        ]));

        $cat = fn (string $n) => Category::where('name', $n)->value('id');

        // [sku, nome, categoria, unidade, custo, venda, mínimo, fornecedor(idx)]
        $catalog = [
            ['BEB-001', 'Refrigerante Cola 2L', 'Bebidas', 'un', '5.20', '8.90', '12', 5],
            ['BEB-002', 'Água Mineral 500ml', 'Bebidas', 'un', '0.90', '2.50', '24', 5],
            ['BEB-003', 'Suco de Uva Integral 1L', 'Bebidas', 'un', '7.50', '12.90', '8', 5],
            ['MER-001', 'Arroz Tipo 1 5kg', 'Mercearia', 'un', '21.00', '29.90', '10', 1],
            ['MER-002', 'Feijão Carioca 1kg', 'Mercearia', 'un', '6.80', '10.50', '15', 1],
            ['MER-003', 'Açúcar Cristal 1kg', 'Mercearia', 'un', '3.40', '5.99', '15', 1],
            ['MER-004', 'Óleo de Soja 900ml', 'Mercearia', 'un', '5.90', '8.99', '12', 1],
            ['LIM-001', 'Detergente Neutro 500ml', 'Limpeza', 'un', '1.60', '2.99', '20', 2],
            ['LIM-002', 'Água Sanitária 2L', 'Limpeza', 'un', '3.10', '5.90', '10', 2],
            ['LIM-003', 'Sabão em Pó 1kg', 'Limpeza', 'un', '9.80', '15.90', '8', 2],
            ['HIG-001', 'Sabonete 90g', 'Higiene e Beleza', 'un', '1.10', '2.50', '30', 2],
            ['HIG-002', 'Papel Higiênico 12 rolos', 'Higiene e Beleza', 'pct', '11.50', '18.90', '10', 2],
            ['HOR-001', 'Banana Prata', 'Hortifruti', 'kg', '3.20', '5.99', '10', 4],
            ['HOR-002', 'Tomate', 'Hortifruti', 'kg', '4.50', '8.49', '8', 4],
            ['PAP-001', 'Caderno 96 folhas', 'Papelaria', 'un', '8.00', '14.90', '10', 3],
            ['PAP-002', 'Caneta Esferográfica Azul', 'Papelaria', 'un', '0.80', '2.00', '40', 3],
            ['FRI-001', 'Queijo Mussarela fatiado', 'Frios e Laticínios', 'kg', '32.00', '46.90', '4', 0],
            ['UTI-001', 'Pilha AA (par)', 'Utilidades', 'cx', '4.20', '8.50', '10', 0],
        ];

        $products = collect($catalog)->map(fn ($p) => Product::create([
            'sku' => $p[0], 'name' => $p[1], 'category_id' => $cat($p[2]), 'unit' => $p[3],
            'cost_price' => $p[4], 'sale_price' => $p[5], 'min_stock' => $p[6],
            'supplier_id' => $suppliers[$p[7]]->id, 'active' => true,
            'description' => 'Produto de demonstração.',
        ]));

        // Entradas confirmadas ao longo dos últimos 35 dias (reposição por fornecedor).
        foreach ($suppliers as $idx => $supplier) {
            $mine = $products->where('supplier_id', $supplier->id);

            if ($mine->isEmpty()) {
                continue;
            }

            foreach ([35, 18] as $daysAgo) {
                $items = $mine->map(fn (Product $p) => [
                    'product_id' => $p->id,
                    'quantity' => $p->allowsFraction() ? '30' : (string) (((int) $p->min_stock) * 3 + 10),
                    'unit_cost' => $p->cost_price,
                ])->values()->all();

                $purchases->create($admin, $supplier->id, $items, null, 'Entrada de demonstração', true, now()->subDays($daysAgo)->setTime(9, 0));
            }
        }

        // Vendas distribuídas nos últimos 30 dias. Falhas por estoque são ignoradas (é demonstração).
        mt_srand(42);
        $methods = array_keys(\App\Models\Sale::PAYMENT_METHODS);

        for ($day = 29; $day >= 0; $day--) {
            $count = mt_rand(2, 6);

            for ($n = 0; $n < $count; $n++) {
                $picked = $products->random(mt_rand(1, 4));
                $items = $picked->map(fn (Product $p) => [
                    'product_id' => $p->id,
                    'quantity' => $p->allowsFraction() ? (string) (mt_rand(5, 30) / 10) : (string) mt_rand(1, 4),
                ])->values()->all();

                try {
                    $sales->finalize(
                        mt_rand(0, 1) ? $operator : $admin,
                        $items,
                        $methods[array_rand($methods)],
                        null,
                        null,
                        (string) Str::uuid(),
                        now()->subDays($day)->setTime(mt_rand(8, 19), mt_rand(0, 59)),
                    );
                } catch (BusinessException) {
                    // estoque insuficiente nesse sorteio: segue o jogo
                }
            }
        }

        $this->command?->info('Dados de demonstração criados: ' . $products->count() . ' produtos, ' . $suppliers->count() . ' fornecedores.');
    }
}
