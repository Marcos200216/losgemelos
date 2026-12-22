<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryPeriodItem extends Model
{
    protected $fillable = [
        'inventory_period_id', 'ingredient_id', 'opening', 'purchases', 'entries',
        'sold', 'waste', 'adjustments', 'expected', 'counted', 'difference', 'unit_cost',
    ];

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class)->withTrashed();
    }
}