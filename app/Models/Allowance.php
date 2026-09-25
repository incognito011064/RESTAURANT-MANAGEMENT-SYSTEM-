<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Allowance extends Model
{
    protected $fillable = ['employee_id', 'label', 'amount', 'is_recurring', 'is_active'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'is_recurring' => 'boolean', 'is_active' => 'boolean'];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
