<?php

namespace App\Http\Controllers;

use App\Services\ServiceClients;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController
{
    public function __construct(private readonly ServiceClients $clients) {}

    public function index(): RedirectResponse
    {
        $role = session('user.role');
        return match ($role) {
            'driver' => redirect()->route('driver.dashboard'),
            'admin' => redirect()->route('admin.dashboard'),
            default => redirect()->route('passenger.dashboard'),
        };
    }

    public function passenger(): View|RedirectResponse
    {
        $activeTrip = null;
        $bcvRate = 47.00;

        try {
            $activeResp = $this->clients->node()->get('/api/trips/active/current');
            if ($activeResp->successful() && $activeResp->json('trip')) {
                $activeTrip = $activeResp->json('trip');
                return redirect()->route('passenger.trips.show', ['id' => $activeTrip['id']]);
            }
        } catch (\Throwable) {
            // continuar mostrando pantalla de solicitud
        }

        try {
            $rateResp = $this->clients->python()->get('/fares/rate');
            if ($rateResp->successful()) {
                $bcvRate = (float) ($rateResp->json('rate') ?? 47.00);
            }
        } catch (\Throwable) {
            // fallback tasa BCV
        }

        return view('passenger.dashboard', [
            'user' => session('user'),
            'bcvRate' => $bcvRate,
        ]);
    }
}
