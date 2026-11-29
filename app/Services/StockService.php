<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Exceptions\InsufficientStockException;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * ÚNICO ponto autorizado a alterar products.stock_quantity.
 * Cada alteração grava uma StockMovement com saldo anterior/posterior,
 * dentro de transação e com bloqueio de linha (SELECT ... FOR UPDATE).
 */
class StockService
{
    /**
     * @param  int  $deltaMilli  variação em milésimos (positivo entra, negativo sai)
     */
    public function move(
        int|Product $product,
        string $type,
        int $deltaMilli,
        ?User $user,
        ?Model $reference = null,
        ?string $reason = null,
    ): StockMovement {
        return DB::transaction(function () use ($product, $type, $deltaMilli, $user, $reference, $reason) {
            if (! array_key_exists($type, StockMovement::TYPES)) {
                throw new BusinessException('Tipo de movimentação inválido.');
            }

            if ($deltaMilli === 0) {
                throw new BusinessException('A quantidade movimentada deve ser diferente de zero.');
            }

            $id = $product instanceof Product ? $product->id : $product;

            /** @var Product $locked */
            $locked = Product::query()->lockForUpdate()->findOrFail($id);

            if (! $locked->allowsFraction() && $deltaMilli % 1000 !== 0) {
                throw new BusinessException("O produto \"{$locked->name}\" só aceita quantidades inteiras.");
            }

            $before = Money::toMilli($locked->stock_quantity);
            $after = $before + $deltaMilli;

            if ($after < 0) {
                throw new InsufficientStockException(sprintf(
                    'Estoque insuficiente para "%s" (saldo: %s %s).',
                    $locked->name,
                    Money::qty($locked->stock_quantity),
                    $locked->unit,
                ));
            }

            $locked->stock_quantity = Money::fromMilli($after);
            $locked->save();

            return StockMovement::create([
                'product_id' => $locked->id,
                'type' => $type,
                'quantity' => Money::fromMilli($deltaMilli),
                'balance_before' => Money::fromMilli($before),
                'balance_after' => Money::fromMilli($after),
                'user_id' => $user?->id,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'reason' => $reason,
            ]);
        });
    }

    /**
     * Ajuste manual (somente usuários autorizados via Gate "adjust-stock", verificado na rota).
     *
     * @param  'in'|'out'|'return'  $kind
     */
    public function adjust(User $user, int $productId, string $kind, string|int|float $quantity, string $reason): StockMovement
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 5) {
            throw new BusinessException('Informe uma justificativa (mínimo de 5 caracteres).');
        }

        try {
            $milli = Money::toMilli($quantity);
        } catch (\InvalidArgumentException) {
            throw new BusinessException('Quantidade inválida.');
        }

        if ($milli <= 0) {
            throw new BusinessException('A quantidade deve ser maior que zero.');
        }

        [$type, $delta] = match ($kind) {
            'in' => [StockMovement::ADJUSTMENT_IN, $milli],
            'return' => [StockMovement::RETURN_IN, $milli],
            'out' => [StockMovement::ADJUSTMENT_OUT, -$milli],
            default => throw new BusinessException('Tipo de ajuste inválido.'),
        };

        return DB::transaction(function () use ($user, $productId, $type, $delta, $reason) {
            $movement = $this->move($productId, $type, $delta, $user, null, $reason);

            AuditLog::record($user, 'stock.adjusted', $movement->product, [
                'type' => $type,
                'quantity' => $movement->quantity,
                'balance_before' => $movement->balance_before,
                'balance_after' => $movement->balance_after,
                'reason' => $reason,
            ]);

            return $movement;
        });
    }
}
