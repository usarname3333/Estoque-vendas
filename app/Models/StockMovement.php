<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Registro imutável: movimentações nunca são editadas nem apagadas. */
class StockMovement extends Model
{
    public const UPDATED_AT = null;

    public const PURCHASE_IN = 'purchase_in';
    public const SALE_OUT = 'sale_out';
    public const RETURN_IN = 'return_in';
    public const ADJUSTMENT_IN = 'adjustment_in';
    public const ADJUSTMENT_OUT = 'adjustment_out';
    public const SALE_REVERSAL = 'sale_reversal';
    public const PURCHASE_REVERSAL = 'purchase_reversal';

    public const TYPES = [
        self::PURCHASE_IN => 'Entrada por compra',
        self::SALE_OUT => 'Saída por venda',
        self::RETURN_IN => 'Devolução',
        self::ADJUSTMENT_IN => 'Ajuste positivo',
        self::ADJUSTMENT_OUT => 'Ajuste negativo',
        self::SALE_REVERSAL => 'Reversão de venda',
        self::PURCHASE_REVERSAL => 'Reversão de entrada',
    ];

    protected $fillable = [
        'product_id', 'type', 'quantity', 'balance_before', 'balance_after',
        'user_id', 'reference_type', 'reference_id', 'reason',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'balance_before' => 'decimal:3',
            'balance_after' => 'decimal:3',
            'created_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
