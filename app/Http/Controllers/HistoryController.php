<?php

namespace App\Http\Controllers;

use App\Enums\HistoryRange;
use App\Http\Requests\HistoryDataRequest;
use App\Services\ReadingAggregator;
use App\Support\DeviceSelection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Carbon\CarbonImmutable;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
    
        $selection = DeviceSelection::fromRequest($request);
        $devices = $selection->devices;
        $device = $selection->device;
        $range = HistoryRange::tryFrom((string) $request->query('range')) ?? HistoryRange::TwentyFourHours;

        $device?->loadMissing('latestReading');

        // Immutable: subSeconds() pada Carbon biasa akan mengubah $to juga.
        $to = CarbonImmutable::now('Asia/Jakarta');
        $from = $to->subSeconds($range->windowSeconds());

        return view('pages.history', compact('devices', 'device', 'range', 'from', 'to'));
    }

    public function data(HistoryDataRequest $request, ReadingAggregator $aggregator): JsonResponse
    {
        $device = $request->user()->devices()->findOrFail($request->validated('device'));
        $range = HistoryRange::from($request->validated('range') ?? HistoryRange::TwentyFourHours->value);

        // Satu "sekarang" untuk query dan batas sumbu grafik.
        $now = CarbonImmutable::now();

        return response()->json([
            'device_id' => $device->id,
            'range' => $range->value,
            'bucket_seconds' => $range->bucketSeconds(),
            'from' => $now->subSeconds($range->windowSeconds())->toIso8601String(),
            'to' => $now->toIso8601String(),
            'points' => $aggregator->aggregate($device, $range, $now),
        ]);
    }
}