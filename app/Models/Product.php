<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    /** Unidades e se aceitam quantidade fracionária. */
    public const UNITS = [
        'un' => ['label' => 'Unidade', 'fraction' => false],
        'cx' => ['label' => 'Caixa', 'fraction' => false],
        'pct' => ['label' => 'Pacote', 'fraction' => false],
        'kg' => ['label' => 'Quilograma', 'fraction' => true],
        'g' => ['label' => 'Grama', 'fraction' => true],
        'l' => ['label' => 'Litro', 'fraction' => true],
        'm' => ['label' => 'Metro', 'fraction' => true],
    ];

    // stock_quantity fica de fora de propósito: só o StockService altera o saldo.
    protected $fillable = [
        'sku', 'barcode', 'name', 'description', 'category_id', 'supplier_id',
        'supplier_name', 'unit', 'cost_price', 'sale_price', 'min_stock', 'active',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'stock_quantity' => 'decimal:3',
            'min_stock' => 'decimal:3',
            'active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function allowsFraction(): bool
    {
        return self::UNITS[$this->unit]['fraction'] ?? false;
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }

    /** Sem estoque: saldo <= 0. */
    public function scopeOutOfStock(Builder $q): Builder
    {
        return $q->where('stock_quantity', '<=', 0);
    }

    /** Estoque baixo: 0 < saldo <= mínimo. */
    public function scopeLowStock(Builder $q): Builder
    {
        return $q->where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '<=', 'min_stock');
    }

    /** Crítico = baixo + sem estoque (saldo <= mínimo). */
    public function scopeCritical(Builder $q): Builder
    {
        return $q->whereColumn('stock_quantity', '<=', 'min_stock');
    }

    public function stockLevel(): string
    {
        $qty = (float) $this->stock_quantity;

        if ($qty <= 0) {
            return 'out';
        }

        return $qty <= (float) $this->min_stock ? 'low' : 'ok';
    }

    /** Quantidade sugerida para reposição: repor até o dobro do mínimo. */
    public function suggestedRestock(): string
    {
        $target = (float) $this->min_stock * 2;
        $need = max($target - (float) $this->stock_quantity, 0);

        return number_format($need, 3, '.', '');
    }
}
