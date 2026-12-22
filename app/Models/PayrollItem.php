<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollItem extends Model
{
    protected $fillable = ['payroll_id', 'type', 'concept', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'float'];
    }

    public function payroll()
    {
        return $this->belongsTo(Payroll::class);
    }
}