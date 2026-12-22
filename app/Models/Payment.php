<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{

    public const CRC = 'CRC';
    public const USD = 'USD';

    public const CASH = 'cash';
    public const SINPE = 'sinpe';
    public const CARD = 'card';

    protected $fillable = [
        'currency',
        'amount_foreign',
        'exchange_rate','sale_id', 'method', 'amount', 'received', 'change_given', 'reference'];

    protected function casts(): array
    {
        return [
            'amount_foreign' => 'decimal:2',
            'exchange_rate' => 'decimal:2',
            'amount' => 'decimal:2',
            'received' => 'decimal:2',
            'change_given' => 'decimal:2',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}