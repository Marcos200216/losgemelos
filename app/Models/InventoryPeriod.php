<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryPeriod extends Model
{
    protected $fillable = [
        'opened_at', 'closed_at', 'start_movement_id',
        'end_movement_id', 'closed_by', 'notes',
    ];

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(InventoryPeriodItem::class);
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public static function current(): self
    {
        $open = static::whereNull('closed_at')->latest('id')->first();

        if ($open) {
            return $open;
        }

        $last = static::latest('id')->first();

        return static::create([
            'opened_at' => $last?->closed_at ?? StockMovement::oldest('id')->first()?->created_at ?? now(),
            'start_movement_id' => $last?->end_movement_id ?? 0,
        ]);
    }
}