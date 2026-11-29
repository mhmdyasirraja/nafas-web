<x-app-layout title="Perangkat">
    @if (session('status'))
        <div class="mb-6 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if (session('new_device'))
        <div class="mb-6 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900" role="alert">
            <p class="font-medium">Perangkat "{{ session('new_device.name') }}" berhasil didaftarkan.</p>
            <p class="mt-2">Salin token ini sekarang. Token <strong>tidak akan ditampilkan lagi</strong>.</p>
            <p class="mt-2">Kode perangkat: <code
                    class="rounded bg-white px-1.5 py-0.5">{{ session('new_device.code') }}</code></p>
            <p class="mt-1">Token: <code
                    class="break-all rounded bg-white px-1.5 py-0.5">{{ session('new_device.token') }}</code></p>
        </div>
    @endif

    <div class="mb-4 flex justify-end">
        <button type="button" x-data="" x-on:click.prevent="$dispatch('open-modal', 'add-device')"
            class="rounded-lg bg-sidebar px-4 py-2 text-sm font-medium text-white hover:opacity-90">
            Tambah perangkat
        </button>
    </div>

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
                        <th class="px-4 py-3 text-right">Aksi</th>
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
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <button type="button" x-data=""
                                    x-on:click.prevent="$dispatch('open-modal', 'edit-device-{{ $device->id }}')"
                                    class="text-sm font-medium text-gray-700 hover:text-gray-900">Ubah</button>
                                <button type="button" x-data=""
                                    x-on:click.prevent="$dispatch('open-modal', 'delete-device-{{ $device->id }}')"
                                    class="ml-3 text-sm font-medium text-status-bahaya hover:opacity-80">Hapus</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @foreach ($devices as $device)
            @include('pages.devices._edit-modal', ['device' => $device])
            @include('pages.devices._delete-modal', ['device' => $device])
        @endforeach
    @endif

    @include('pages.devices._create-modal')
</x-app-layout>