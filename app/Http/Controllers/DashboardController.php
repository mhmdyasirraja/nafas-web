<?php

namespace App\Http\Controllers;

use App\Support\DashboardStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {

        $devices = $request->user()->devices()->orderBy('name')->get();


        $device = $devices->firstWhere('id', (int) $request->query('device')) ?? $devices->first();

        $device?->loadMissing('latestReading');

        $status = DashboardStatus::for($device?->latestReading?->status_level);

        return view('dashboard', compact('devices', 'device', 'status'));

    }
}