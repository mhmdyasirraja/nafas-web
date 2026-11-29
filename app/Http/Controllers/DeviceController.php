<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Http\Requests\StoreDeviceRequest;
use App\Models\Device;
use App\Http\Requests\UpdateDeviceRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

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

    public function store(StoreDeviceRequest $request): RedirectResponse
    {
        [$plainToken, $tokenHash] = Device::generateToken();

        // make() lewat relasi mengisi user_id otomatis; $fillable membuang field asing.
        $device = $request->user()->devices()->make($request->validated());
        $device->forceFill([
            'device_code' => $this->generateDeviceCode(),
            'token_hash' => $tokenHash,
        ])->save();

        return redirect()
            ->route('devices.index')
            ->with('new_device', [
                'name' => $device->name,
                'code' => $device->device_code,
                'token' => $plainToken,
            ]);
    }

    private function generateDeviceCode(): string
    {
        do {
            $code = 'CO-' . Str::upper(Str::random(6));
        } while (Device::where('device_code', $code)->exists());

        return $code;
    }

    public function update(UpdateDeviceRequest $request, Device $device): RedirectResponse
    {
        $device->fill($request->validated());

        // D7: alat menjemput konfigurasi dari respons POST; config_version memberi tahu ada perubahan.
        if ($device->isDirty(['warning_ppm', 'danger_ppm', 'send_interval_seconds', 'buzzer_max_seconds'])) {
            $device->config_version++;
        }

        $device->save();

        return redirect()->route('devices.index')->with('status', 'Perangkat diperbarui.');
    }

    public function destroy(Device $device): RedirectResponse
    {
        Gate::authorize('delete', $device);

        $device->delete();

        return redirect()->route('devices.index')->with('status', 'Perangkat dihapus.');
    }
}