<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    public const FREQUENCIES = [
        'day' => 'Por día',
        'week' => 'Semanal',
        'biweek' => 'Quincenal',
        'month' => 'Mensual',
    ];

    protected $fillable = ['name', 'position', 'pay_frequency', 'amount', 'is_active'];

    protected function casts(): array
    {
        return ['amount' => 'float', 'is_active' => 'boolean'];
    }

    public function advances()
    {
        return $this->hasMany(EmployeeAdvance::class);
    }

    public function payrolls()
    {
        return $this->hasMany(Payroll::class);
    }
}