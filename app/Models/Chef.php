<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Chef extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'position', 'photo', 'biography', 'signature_dish', 'social_links',
        'status', 'display_order',
    ];

    protected function casts(): array
    {
        return ['social_links' => 'array', 'display_order' => 'integer'];
    }
}
