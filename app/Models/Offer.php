<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

class Offer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'description', 'image', 'discount', 'discount_type',
        'starts_at', 'ends_at', 'featured', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount' => 'decimal:2', 'starts_at' => 'date', 'ends_at' => 'date',
            'featured' => 'boolean', 'is_active' => 'boolean',
        ];
    }

    public function scopeLive($query)
    {
        return $query->where('is_active', true)->whereDate('starts_at', '<=', now())->whereDate('ends_at', '>=', now());
    }
}
