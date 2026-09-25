<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReservationRequest;
use App\Models\Reservation;
use App\Models\ReservationSeat;
use App\Models\Role;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function create(): View
    {
        return view('public.reservations', ['seats' => ReservationSeat::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(ReservationRequest $request, ActivityLogger $logger): View|RedirectResponse
    {
        return DB::transaction(function () use ($request, $logger) {

            $data = $request->validated();
            $seat = ReservationSeat::query()->whereKey($data['reservation_seat_id'])->where('is_active', true)->lockForUpdate()->firstOrFail();
            if ((int) $data['party_size'] > $seat->capacity) {
                return back()->withInput()->withErrors(['party_size' => "This area seats up to {$seat->capacity} guests."]);
            }

            $existing = Reservation::query()
                ->where('reservation_seat_id', $seat->id)
                ->whereDate('reservation_date', $data['reservation_date'])
                ->whereTime('reservation_time', $data['reservation_time'].':00')
                ->whereIn('status', ['pending', 'confirmed'])->sum('party_size');
            if ($existing + (int) $data['party_size'] > $seat->capacity) {
                return back()->withInput()->withErrors(['reservation_time' => 'That seating area is already spoken for at this time. Please choose another.']);
            }

            $reservation = Reservation::create($data + [
                'reservation_code' => 'RF-'.strtoupper(Str::random(8)),
                'status' => 'pending',
                'source' => 'website',
            ]);

            $adminRoleIds = Role::whereIn('slug', ['super-admin', 'admin', 'manager'])->pluck('id');
            foreach (User::whereIn('role_id', $adminRoleIds)->get() as $user) {
                SystemNotification::create([
                    'user_id' => $user->id, 'type' => 'reservation', 'title' => 'New reservation request',
                    'message' => $reservation->full_name.' requested a table for '.$reservation->party_size.' on '.$reservation->reservation_date->format('M j').'.',
                    'data' => ['reservation_id' => $reservation->id],
                ]);
            }
            $logger->log('reservations', 'created', 'New reservation '.$reservation->reservation_code.' was submitted.');

            return view('public.reservation-confirmation', compact('reservation'));
        }, 3);
    }
}
