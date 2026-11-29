<x-modal :name="'delete-device-' . $device->id" maxWidth="md" focusable>
    <form method="POST" action="{{ route('devices.destroy', $device) }}" class="p-6">
        @csrf
        @method('DELETE')

        <h2 class="text-lg font-medium text-gray-900">Hapus "{{ $device->name }}"?</h2>
        <p class="mt-2 text-sm text-gray-600">
            Semua riwayat pembacaan, aktivitas, dan notifikasi perangkat ini ikut terhapus
            dan tidak bisa dikembalikan. Alat dengan token lama tidak akan bisa mengirim data lagi.
        </p>

        <div class="mt-6 flex items-center justify-end gap-3">
            <button type="button" x-on:click="$dispatch('close')"
                class="text-sm text-gray-600 hover:text-gray-900">Batal</button>
            <button type="submit"
                class="rounded-lg bg-status-bahaya px-4 py-2 text-sm font-medium text-white hover:opacity-90">Hapus
                perangkat</button>
        </div>
    </form>
</x-modal>