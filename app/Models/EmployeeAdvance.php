<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeAdvance extends Model
{
    protected $fillable = [
        'employee_id', 'user_id', 'given_at', 'amount', 'installment', 'reason',
        'method', 'cash_session_id', 'token', 'voided_at', 'voided_by', 'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'given_at' => 'date',
            'amount' => 'float',
            'installment' => 'float',
            'voided_at' => 'datetime',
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

    public function applications()
    {
        return $this->hasMany(PayrollAdvance::class);
    }

    /** Lo que falta rebajar de este vale. Los pagos anulados no cuentan. */
    public function pending(): float
    {
        if ($this->voided_at) {
            return 0;
        }

        $used = (float) $this->applications()
            ->whereHas('payroll', fn ($q) => $q->whereNull('voided_at'))
            ->sum('amount');

        return round($this->amount - $used, 2);
    }
}