<x-app-layout title="Perangkat">
    @if ($devices->isEmpty())
        <p class="text-gray-500">Belum ada perangkat terdaftar.</p>
    @else
        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Perangkat</th>
                        <th class="px-4 py-3">Lokasi</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Terakhir terlihat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($devices as $device)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-900">{{ $device->name }}</p>
                                <p class="text-xs text-gray-500">{{ $device->device_code }}</p>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ $device->location ?? '-' }}</td>
                            <td class="px-4 py-3">
                                @if ($device->isOnline())
                                    <x-status-badge :level="$device->latestReading?->status_level" />
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-gray-400" aria-hidden="true"></span>
                                        Offline
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-600">
                                {{ $device->last_seen_at?->locale('id')->diffForHumans() ?? 'Belum pernah' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-app-layout>