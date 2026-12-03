<?php

namespace App\Http\Controllers;

use App\Enums\HistoryRange;
use App\Http\Requests\HistoryDataRequest;
use App\Services\ReadingAggregator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Carbon\CarbonImmutable;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $devices = $request->user()->devices()->orderBy('name')->get();

        $device = $devices->firstWhere('id', (int) $request->query('device')) ?? $devices->first();
        $range = HistoryRange::tryFrom((string) $request->query('range')) ?? HistoryRange::TwentyFourHours;

        $device?->loadMissing('latestReading');

        // Immutable: subSeconds() pada Carbon biasa akan mengubah $to juga.
        $to = CarbonImmutable::now('Asia/Jakarta');
        $from = $to->subSeconds($range->windowSeconds());

        return view('pages.history', compact('devices', 'device', 'range', 'from', 'to'));
    }

    public function data(HistoryDataRequest $request, ReadingAggregator $aggregator): JsonResponse
    {
        // Query dimulai dari relasi user: perangkat orang lain = 404, bukan 403,
        // supaya keberadaan ID perangkat milik orang lain tidak bocor.
        $device = $request->user()->devices()->findOrFail($request->validated('device'));

        $range = HistoryRange::from($request->validated('range') ?? HistoryRange::TwentyFourHours->value);

        return response()->json([
            'device_id' => $device->id,
            'range' => $range->value,
            'bucket_seconds' => $range->bucketSeconds(),
            'points' => $aggregator->aggregate($device, $range),
        ]);
    }
}