<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    protected $fillable = [
        'employee_id', 'user_id', 'pay_frequency', 'rate', 'period_start', 'period_end',
        'days', 'base', 'extras', 'deductions', 'advances', 'total', 'method',
        'cash_session_id', 'paid_at', 'notes', 'token', 'voided_at', 'voided_by', 'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'paid_at' => 'datetime',
            'voided_at' => 'datetime',
            'rate' => 'float',
            'days' => 'float',
            'base' => 'float',
            'extras' => 'float',
            'deductions' => 'float',
            'advances' => 'float',
            'total' => 'float',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function advanceLines()
    {
        return $this->hasMany(PayrollAdvance::class);
    }
}