<x-app-layout title="Dashboard">
    @if ($devices->isEmpty())
        <div class="mx-auto max-w-xl rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center">
            <h1 class="text-xl font-semibold text-gray-900">Belum ada perangkat</h1>
            <p class="mt-2 text-sm text-gray-500">
                Daftarkan perangkat nafas. pertama Anda untuk mulai memantau kadar CO.
            </p>
            <a href="{{ route('devices.index') }}"
                class="mt-6 inline-flex rounded-lg bg-sidebar px-4 py-2 text-sm font-medium text-white hover:opacity-90">
                Tambah perangkat
            </a>
        </div>
    @else
        <div class="mx-auto max-w-6xl space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Ringkasan pemantauan</h1>
                    <p class="mt-1 text-sm text-gray-500">Satu mobil, satu pandangan untuk udara kabin yang lebih terpantau.
                    </p>
                </div>

                {{-- Form GET + auto-submit; <noscript> sebagai cadangan (T28) --}}
                    <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                        <label for="device" class="sr-only">Pilih perangkat</label>
                        <select id="device" name="device" x-on:change="$el.form.submit()"
                            class="rounded-lg border-gray-200 bg-white text-sm text-gray-700 shadow-sm focus:border-sidebar focus:ring-sidebar">
                            @foreach ($devices as $item)
                                <option value="{{ $item->id }}" @selected($item->id === $device->id)>
                                    {{ $item->name }}@if ($item->location) · {{ $item->location }}@endif
                                </option>
                            @endforeach
                        </select>
                        <noscript>
                            <button type="submit"
                                class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm">Tampilkan</button>
                        </noscript>
                    </form>
            </div>

            <x-status-banner :status="$status" />
            <p class="text-sm text-gray-600">Status terakhir: <x-status-badge :level="$status->level" /></p>
        </div>
    @endif
</x-app-layout>