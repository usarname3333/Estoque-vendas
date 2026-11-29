<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Exceptions\InsufficientStockException;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PurchaseService
{
    public function __construct(private StockService $stock)
    {
    }

    /**
     * Cria uma entrada. Rascunhos NÃO alteram estoque; só a confirmação o faz.
     *
     * @param  array<int, array{product_id:int|string, quantity:string|int|float, unit_cost:string|int|float}>  $items
     */
    public function create(
        User $user,
        int $supplierId,
        array $items,
        string|int|float|null $discount = null,
        ?string $notes = null,
        bool $confirm = false,
        ?CarbonInterface $purchasedAt = null,
    ): Purchase {
        if ($items === []) {
            throw new BusinessException('Adicione ao menos um produto à entrada.');
        }

        return DB::transaction(function () use ($user, $supplierId, $items, $discount, $notes, $confirm, $purchasedAt) {
            $purchase = Purchase::create([
                'number' => 'TMP-' . Str::random(20),
                'supplier_id' => $supplierId,
                'user_id' => $user->id,
                'status' => Purchase::STATUS_DRAFT,
                'purchased_at' => $purchasedAt ?? now(),
                'subtotal' => '0.00',
                'discount' => '0.00',
                'total' => '0.00',
                'notes' => $notes,
            ]);

            $subtotal = 0;

            foreach ($items as $row) {
                try {
                    $qty = Money::toMilli($row['quantity']);
                    $cost = Money::toCents($row['unit_cost']);
                } catch (InvalidArgumentException) {
                    throw new BusinessException('Quantidade ou custo inválido em um dos itens.');
                }

                if ($qty <= 0) {
                    throw new BusinessException('A quantidade de cada item deve ser maior que zero.');
                }

                if ($cost < 0) {
                    throw new BusinessException('O custo unitário não pode ser negativo.');
                }

                $product = Product::query()->find((int) $row['product_id']);

                if (! $product) {
                    throw new BusinessException('Produto não encontrado.');
                }

                if (! $product->allowsFraction() && $qty % 1000 !== 0) {
                    throw new BusinessException("O produto \"{$product->name}\" só aceita quantidades inteiras.");
                }

                $line = Money::lineTotal($qty, $cost);
                $subtotal += $line;

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'quantity' => Money::fromMilli($qty),
                    'unit_cost' => Money::fromCents($cost),
                    'subtotal' => Money::fromCents($line),
                ]);
            }

            try {
                $discountCents = $discount === null || $discount === '' ? 0 : Money::toCents($discount);
            } catch (InvalidArgumentException) {
                throw new BusinessException('Desconto inválido.');
            }

            if ($discountCents < 0 || $discountCents > $subtotal) {
                throw new BusinessException('O desconto deve estar entre zero e o subtotal da entrada.');
            }

            $purchase->forceFill([
                'number' => sprintf('C%06d', $purchase->id),
                'subtotal' => Money::fromCents($subtotal),
                'discount' => Money::fromCents($discountCents),
                'total' => Money::fromCents($subtotal - $discountCents),
            ])->save();

            AuditLog::record($user, 'purchase.created', $purchase, ['total' => $purchase->total]);

            return $confirm ? $this->confirm($purchase, $user) : $purchase->load('items.product', 'supplier');
        });
    }

    /** Confirma um rascunho: gera as movimentações e atualiza o estoque, tudo em uma transação. */
    public function confirm(Purchase $purchase, User $user): Purchase
    {
        return DB::transaction(function () use ($purchase, $user) {
            /** @var Purchase $locked */
            $locked = Purchase::query()->lockForUpdate()->findOrFail($purchase->id);

            if ($locked->status !== Purchase::STATUS_DRAFT) {
                throw new BusinessException('Esta entrada já foi processada e não pode ser confirmada novamente.');
            }

            $items = $locked->items()->orderBy('product_id')->orderBy('id')->get();

            foreach ($items as $item) {
                $this->stock->move(
                    $item->product_id,
                    StockMovement::PURCHASE_IN,
                    Money::toMilli($item->quantity),
                    $user,
                    $locked,
                );

                if (config('estoque.update_cost_on_purchase')) {
                    Product::query()->whereKey($item->product_id)->update(['cost_price' => $item->unit_cost]);
                }
            }

            $locked->forceFill(['status' => Purchase::STATUS_CONFIRMED, 'confirmed_at' => now()])->save();

            AuditLog::record($user, 'purchase.confirmed', $locked, ['total' => $locked->total]);

            return $locked->load('items.product', 'supplier');
        });
    }

    /**
     * Cancela uma entrada. Se já confirmada, reverte o estoque de forma rastreável.
     * Falha (sem alterar nada) se a reversão deixaria algum saldo negativo.
     */
    public function cancel(Purchase $purchase, User $user, string $reason): Purchase
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 5) {
            throw new BusinessException('Informe a justificativa do cancelamento (mínimo de 5 caracteres).');
        }

        return DB::transaction(function () use ($purchase, $user, $reason) {
            /** @var Purchase $locked */
            $locked = Purchase::query()->lockForUpdate()->findOrFail($purchase->id);

            if ($locked->status === Purchase::STATUS_CANCELLED) {
                throw new BusinessException('Esta entrada já foi cancelada.');
            }

            if ($locked->status === Purchase::STATUS_CONFIRMED) {
                $items = $locked->items()->orderBy('product_id')->orderBy('id')->get();

                foreach ($items as $item) {
                    try {
                        $this->stock->move(
                            $item->product_id,
                            StockMovement::PURCHASE_REVERSAL,
                            -Money::toMilli($item->quantity),
                            $user,
                            $locked,
                            "Cancelamento da entrada {$locked->number}: {$reason}",
                        );
                    } catch (InsufficientStockException $e) {
                        throw new BusinessException(
                            'Não é possível cancelar: a reversão deixaria o estoque negativo. '
                            . $e->getMessage()
                            . ' Registre antes um ajuste de estoque autorizado.'
                        );
                    }
                }
            }

            $locked->forceFill([
                'status' => Purchase::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $user->id,
                'cancel_reason' => $reason,
            ])->save();

            AuditLog::record($user, 'purchase.cancelled', $locked, ['reason' => $reason]);

            return $locked;
        });
    }
}
