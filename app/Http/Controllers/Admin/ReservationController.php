<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\ReservationSeat;
use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function index(Request $request): View
    {
        $reservations = Reservation::with('seat')->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))->latest('reservation_date')->latest('reservation_time')->paginate(15)->withQueryString();

        return view('admin.reservations.index', compact('reservations'));
    }

    public function update(Request $request, Reservation $reservation, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:pending,confirmed,cancelled,completed'], 'admin_notes' => ['nullable', 'string', 'max:1000']]);

        return DB::transaction(function () use ($data, $request, $reservation, $logger) {
            $seat = ReservationSeat::whereKey($reservation->reservation_seat_id)->lockForUpdate()->firstOrFail();
            $reservation = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if (in_array($data['status'], ['pending', 'confirmed'], true)) {
                $reserved = Reservation::where('reservation_seat_id', $seat->id)->where('id', '!=', $reservation->id)
                    ->whereDate('reservation_date', $reservation->reservation_date->toDateString())
                    ->whereTime('reservation_time', Carbon::parse($reservation->reservation_time)->format('H:i:s'))
                    ->whereIn('status', ['pending', 'confirmed'])->sum('party_size');
                if (! $seat->is_active || $reserved + $reservation->party_size > $seat->capacity) {
                    throw ValidationException::withMessages(['status' => 'The seating area is unavailable or has insufficient capacity.']);
                }
            }
            $data['confirmed_by'] = $data['status'] === 'confirmed' ? $request->user()->id : $reservation->confirmed_by;
            $reservation->update($data);
            $logger->log('reservations', 'status_updated', 'Reservation '.$reservation->reservation_code.' marked '.$reservation->status.'.');

            return back()->with('success', 'Reservation status updated.');
        }, 3);
    }
}
