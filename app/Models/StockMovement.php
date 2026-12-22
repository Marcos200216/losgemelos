<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    public const PURCHASE = 'purchase';
    public const SALE = 'sale';
    public const VOID = 'void';
    public const WASTE = 'waste';
    public const ADJUSTMENT = 'adjustment';
        public const ENTRY = 'entry';

    protected $fillable = [
        'ingredient_id', 'type', 'quantity', 'stock_after',
        'unit_cost', 'user_id', 'reference_type', 'reference_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'stock_after' => 'decimal:3',
            'unit_cost' => 'decimal:4',
        ];
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}