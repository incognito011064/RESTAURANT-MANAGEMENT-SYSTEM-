<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'rating', 'review', 'profile_image', 'status',
        'featured', 'verified_customer',
    ];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'featured' => 'boolean', 'verified_customer' => 'boolean'];
    }

    public function replies()
    {
        return $this->hasMany(ReviewReply::class);
    }
}
