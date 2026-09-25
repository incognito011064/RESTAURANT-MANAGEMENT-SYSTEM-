<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'menu_category_id', 'name', 'slug', 'description', 'price', 'image', 'ingredients',
        'dietary_tags', 'dietary_information', 'preparation_time', 'chef_recommendation',
        'wine_pairing', 'featured', 'available', 'status', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2', 'dietary_tags' => 'array', 'featured' => 'boolean',
            'available' => 'boolean', 'preparation_time' => 'integer', 'sort_order' => 'integer',
        ];
    }

    public function category()
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }
}
