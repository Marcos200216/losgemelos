<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollAdvance extends Model
{
    protected $fillable = ['payroll_id', 'employee_advance_id', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'float'];
    }

    public function payroll()
    {
        return $this->belongsTo(Payroll::class);
    }

    public function advance()
    {
        return $this->belongsTo(EmployeeAdvance::class, 'employee_advance_id');
    }
}