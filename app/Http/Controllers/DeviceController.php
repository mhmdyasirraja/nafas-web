<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function index(Request $request): View
    {
        $devices = $request->user()
            ->devices()
            ->with('latestReading')
            ->orderBy('name')
            ->get();

        return view('pages.devices.index', compact('devices'));
    }
}