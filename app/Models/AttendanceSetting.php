<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSetting extends Model
{
    protected $fillable = ['work_start', 'grace_period', 'work_end', 'break_duration', 'overtime_start'];

    protected function casts(): array
    {
        return ['grace_period' => 'integer', 'break_duration' => 'integer'];
    }
}
