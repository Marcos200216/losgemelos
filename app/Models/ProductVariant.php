<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    use SoftDeletes;

    protected $fillable = ['product_id', 'name', 'price', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function recipeItems(): HasMany
    {
        return $this->hasMany(RecipeItem::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Costo de preparar esta variante según su receta. */
    public function recipeCost(): float
    {
        $this->loadMissing('recipeItems.ingredient');

        return (float) $this->recipeItems->sum(
            fn ($item) => (float) $item->quantity * (float) $item->ingredient->cost
        );
    }
}