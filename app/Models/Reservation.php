<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'reservation_code', 'reservation_seat_id', 'full_name', 'phone', 'email',
        'party_size', 'reservation_date', 'reservation_time', 'special_request',
        'status', 'source', 'admin_notes', 'confirmed_by',
    ];

    protected function casts(): array
    {
        return ['reservation_date' => 'date', 'party_size' => 'integer'];
    }

    public function seat()
    {
        return $this->belongsTo(ReservationSeat::class, 'reservation_seat_id');
    }

    public function confirmer()
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
