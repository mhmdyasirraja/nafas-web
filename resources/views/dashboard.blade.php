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
        <p class="text-gray-600">Dashboard {{ $device->name }} segera hadir.</p>
    @endif
</x-app-layout>