<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    public const COMPLETED = 'completed';
    public const VOIDED = 'voided';

    protected $fillable = [
        'discount_reason',
        'number', 'user_id', 'cash_session_id', 'customer_name',
        'client_id', 'is_credit', 'credit_paid',
        'subtotal', 'discount', 'tax', 'total', 'status',
        'sold_at', 'voided_at', 'voided_by', 'void_reason', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'returned' => 'decimal:2',
            'is_credit' => 'boolean',
            'credit_paid' => 'decimal:2',
            'sold_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function creditPayments(): HasMany
    {
        return $this->hasMany(CreditPayment::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SaleReturn::class);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::COMPLETED);
    }

    /** Ventas fiadas que todavía deben algo. */
    public function scopeOwing($query)
    {
        return $query->completed()
            ->where('is_credit', true)
            ->whereRaw('credit_paid < total - returned');
    }

    public function balance(): float
    {
        if (! $this->is_credit || $this->isVoided()) {
            return 0;
        }

        return max(0, round((float) $this->total - (float) $this->returned - (float) $this->credit_paid, 2));
    }

    public function isVoided(): bool
    {
        return $this->status === self::VOIDED;
    }
}