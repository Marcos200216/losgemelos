<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    protected $fillable = ['user_id', 'supplier', 'purchased_at', 'total', 'notes', 'voided_at', 'voided_by', 'void_reason', 'payment_type', 'due_date', 'paid_total'];

    protected function casts(): array
    {
        return [
            'purchased_at' => 'datetime',
            'voided_at' => 'datetime',
            'due_date' => 'date',
            'total' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

        public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PurchasePayment::class);
    }
    
}
