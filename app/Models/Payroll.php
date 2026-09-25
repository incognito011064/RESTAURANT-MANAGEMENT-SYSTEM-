<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'payroll_period_id', 'employee_id', 'basic_pay', 'overtime_pay', 'allowances',
        'bonuses', 'deductions', 'absence_deduction', 'late_deduction', 'net_pay',
        'paid_days', 'absence_days', 'overtime_minutes', 'status', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'basic_pay' => 'decimal:2', 'overtime_pay' => 'decimal:2', 'allowances' => 'decimal:2',
            'bonuses' => 'decimal:2', 'deductions' => 'decimal:2', 'absence_deduction' => 'decimal:2',
            'late_deduction' => 'decimal:2', 'net_pay' => 'decimal:2', 'approved_at' => 'datetime',
        ];
    }

    public function period()
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function items()
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
