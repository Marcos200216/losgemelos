<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Client extends Model
{
    protected $fillable = ['name', 'phone', 'note', 'credit_limit', 'is_active', 'user_id'];

    protected function casts(): array
    {
        return [
            'credit_limit' => 'decimal:2',
            'is_active'    => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}