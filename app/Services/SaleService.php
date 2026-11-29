<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Exceptions\InsufficientStockException;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SaleService
{
    public function __construct(private StockService $stock)
    {
    }

    /**
     * Finaliza uma venda. O servidor recalcula TUDO (preço, custo, totais) a partir do banco;
     * o navegador só informa produtos, quantidades, desconto, forma de pagamento e valor recebido.
     *
     * @param  array<int, array{product_id:int|string, quantity:string|int|float}>  $items
     */
    public function finalize(
        User $user,
        array $items,
        string $paymentMethod,
        string|int|float|null $discount,
        string|int|float|null $amountReceived,
        string $idempotencyKey,
        ?CarbonInterface $soldAt = null,
    ): Sale {
        // Repetição do mesmo envio (duplo clique, reenvio do navegador): devolve a venda já criada.
        if ($existing = Sale::query()->where('idempotency_key', $idempotencyKey)->first()) {
            return $existing;
        }

        try {
            return DB::transaction(fn () => $this->createSale(
                $user, $items, $paymentMethod, $discount, $amountReceived, $idempotencyKey, $soldAt
            ));
        } catch (QueryException $e) {
            // Corrida entre dois envios simultâneos: a restrição UNIQUE barrou o segundo.
            if ($existing = Sale::query()->where('idempotency_key', $idempotencyKey)->first()) {
                return $existing;
            }

            throw $e;
        }
    }

    private function createSale(
        User $user,
        array $items,
        string $paymentMethod,
        string|int|float|null $discount,
        string|int|float|null $amountReceived,
        string $idempotencyKey,
        ?CarbonInterface $soldAt,
    ): Sale {
        if ($items === []) {
            throw new BusinessException('Adicione ao menos um item à venda.');
        }

        if (! array_key_exists($paymentMethod, Sale::PAYMENT_METHODS)) {
            throw new BusinessException('Forma de pagamento inválida.');
        }

        // Une linhas repetidas do mesmo produto e ordena por id (ordem fixa de bloqueio evita deadlock).
        $wanted = [];

        foreach ($items as $row) {
            try {
                $qty = Money::toMilli($row['quantity']);
            } catch (InvalidArgumentException) {
                throw new BusinessException('Quantidade inválida em um dos itens.');
            }

            if ($qty <= 0) {
                throw new BusinessException('A quantidade de cada item deve ser maior que zero.');
            }

            $pid = (int) $row['product_id'];
            $wanted[$pid] = ($wanted[$pid] ?? 0) + $qty;
        }

        ksort($wanted);

        // Bloqueia as linhas de estoque até o fim da transação.
        $products = Product::query()
            ->whereIn('id', array_keys($wanted))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $lines = [];
        $subtotal = 0;

        foreach ($wanted as $pid => $qty) {
            /** @var Product|null $product */
            $product = $products->get($pid);

            if (! $product) {
                throw new BusinessException('Um dos produtos não foi encontrado.');
            }

            if (! $product->active) {
                throw new BusinessException("O produto \"{$product->name}\" está inativo.");
            }

            if (! $product->allowsFraction() && $qty % 1000 !== 0) {
                throw new BusinessException("O produto \"{$product->name}\" só aceita quantidades inteiras.");
            }

            if ($qty > Money::toMilli($product->stock_quantity)) {
                throw new InsufficientStockException(sprintf(
                    'Estoque insuficiente para "%s" (disponível: %s %s).',
                    $product->name,
                    Money::qty($product->stock_quantity),
                    $product->unit,
                ));
            }

            $price = Money::toCents($product->sale_price);
            $cost = Money::toCents($product->cost_price);
            $line = Money::lineTotal($qty, $price);

            $lines[] = [
                'product' => $product,
                'qty' => $qty,
                'price' => $price,
                'cost' => $cost,
                'subtotal' => $line,
                'cost_subtotal' => Money::lineTotal($qty, $cost),
            ];

            $subtotal += $line;
        }

        $discountCents = $this->cents($discount, 'Desconto inválido.');

        if ($discountCents < 0 || $discountCents > $subtotal) {
            throw new BusinessException('O desconto deve estar entre zero e o subtotal da venda.');
        }

        if (! $user->isAdmin()) {
            $max = Setting::maxOperatorDiscountPercent();

            if ($discountCents * 100 > $subtotal * $max) {
                throw new BusinessException("Seu perfil permite desconto de até {$max}% da venda.");
            }
        }

        $total = $subtotal - $discountCents;
        $received = null;
        $change = null;

        if ($paymentMethod === 'cash') {
            $received = $amountReceived === null || $amountReceived === ''
                ? $total
                : $this->cents($amountReceived, 'Valor recebido inválido.');

            if ($received < $total) {
                throw new BusinessException('O valor recebido é menor que o total da venda.');
            }

            $change = $received - $total;
        }

        $sale = Sale::create([
            'number' => 'TMP-' . Str::random(20),
            'idempotency_key' => $idempotencyKey,
            'user_id' => $user->id,
            'status' => Sale::STATUS_COMPLETED,
            'payment_method' => $paymentMethod,
            'subtotal' => Money::fromCents($subtotal),
            'discount' => Money::fromCents($discountCents),
            'total' => Money::fromCents($total),
            'amount_received' => $received === null ? null : Money::fromCents($received),
            'change_amount' => $change === null ? null : Money::fromCents($change),
            'sold_at' => $soldAt ?? now(),
        ]);

        $sale->forceFill(['number' => sprintf('V%06d', $sale->id)])->save();

        foreach ($lines as $l) {
            SaleItem::create([
                'sale_id' => $sale->id,
                'product_id' => $l['product']->id,
                'quantity' => Money::fromMilli($l['qty']),
                'unit_price' => Money::fromCents($l['price']),
                'unit_cost' => Money::fromCents($l['cost']),     // custo histórico
                'subtotal' => Money::fromCents($l['subtotal']),
                'cost_subtotal' => Money::fromCents($l['cost_subtotal']),
            ]);

            $this->stock->move($l['product'], StockMovement::SALE_OUT, -$l['qty'], $user, $sale);
        }

        AuditLog::record($user, 'sale.created', $sale, [
            'total' => $sale->total,
            'payment_method' => $paymentMethod,
            'items' => count($lines),
        ]);

        return $sale->load('items.product', 'user');
    }

    /** Cancela uma venda concluída, devolvendo os itens ao estoque. Só pode ocorrer uma vez. */
    public function cancel(Sale $sale, User $user, string $reason): Sale
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 5) {
            throw new BusinessException('Informe a justificativa do cancelamento (mínimo de 5 caracteres).');
        }

        return DB::transaction(function () use ($sale, $user, $reason) {
            /** @var Sale $locked */
            $locked = Sale::query()->lockForUpdate()->findOrFail($sale->id);

            if ($locked->status !== Sale::STATUS_COMPLETED) {
                throw new BusinessException('Esta venda já foi cancelada.');
            }

            $items = $locked->items()->orderBy('product_id')->orderBy('id')->get();

            foreach ($items as $item) {
                $this->stock->move(
                    $item->product_id,
                    StockMovement::SALE_REVERSAL,
                    Money::toMilli($item->quantity),
                    $user,
                    $locked,
                    "Cancelamento da venda {$locked->number}: {$reason}",
                );
            }

            $locked->forceFill([
                'status' => Sale::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $user->id,
                'cancel_reason' => $reason,
            ])->save();

            AuditLog::record($user, 'sale.cancelled', $locked, [
                'reason' => $reason,
                'total' => $locked->total,
            ]);

            return $locked;
        });
    }

    private function cents(string|int|float|null $value, string $error): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        try {
            return Money::toCents($value);
        } catch (InvalidArgumentException) {
            throw new BusinessException($error);
        }
    }
}
