<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebsiteSection extends Model
{
    use HasFactory;

    protected $fillable = ['section_key', 'title', 'eyebrow', 'content', 'image', 'data', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['data' => 'array', 'sort_order' => 'integer', 'is_active' => 'boolean'];
    }
}
