<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayrollPeriod extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'starts_at', 'ends_at', 'status', 'approved_by', 'approved_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'ends_at' => 'date', 'approved_at' => 'datetime'];
    }

    public function payrolls()
    {
        return $this->hasMany(Payroll::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
