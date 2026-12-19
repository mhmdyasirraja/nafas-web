<x-app-layout title="Pemberitahuan">
    @if ($devices->isEmpty())
        <div class="mx-auto max-w-3xl rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center">
            <p class="font-medium text-gray-900">Belum ada perangkat</p>
            <p class="mt-1 text-sm text-gray-500">Pengaturan Telegram dibuat per perangkat. Daftarkan perangkat dulu.</p>
            <a href="{{ route('devices.index') }}"
               class="mt-4 inline-block text-sm font-medium text-emerald-700 hover:underline">
                Ke halaman Perangkat
            </a>
        </div>
    @else
        @php
            $chatId = $device->telegram_chat_id;
            $maskedChatId = $chatId ? '•••• '.substr($chatId, -4) : null;
            $bag = $errors->getBag('notificationSettings');
        @endphp

        <div class="mx-auto max-w-6xl space-y-4">
            @if (session('status'))
                <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-2 text-sm text-green-800" role="status">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Header + selector perangkat --}}
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-gray-900">Pemberitahuan &amp; Telegram</h2>
                    <p class="text-sm text-gray-500">Atur cara perangkat memberi kabar, tanpa kehilangan sinyal penting.</p>
                </div>

                <form method="GET" action="{{ route('notifications') }}" class="sm:w-72">
                    <label for="device" class="sr-only">Perangkat</label>
                    <select id="device" name="device" x-on:change="$el.form.submit()"
                            class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-600 focus:ring-emerald-600">
                        @foreach ($devices as $d)
                            <option value="{{ $d->id }}" @selected($d->is($device))>
                                {{ $d->name }}@if ($d->location) · {{ $d->location }}@endif
                            </option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="mt-2 text-sm underline">Tampilkan</button></noscript>
                </form>
            </div>

            <div class="grid gap-4 lg:grid-cols-5">
                {{-- Kolom kiri --}}
                <div class="space-y-4 lg:col-span-3">

                    {{-- Koneksi Telegram --}}
                    <section class="rounded-xl border border-gray-200 bg-white shadow-sm" aria-labelledby="telegram-heading">
                        <div class="flex items-center justify-between gap-3 px-4 pt-4">
                            <h3 id="telegram-heading" class="text-sm font-semibold text-gray-900">Koneksi Telegram</h3>
                            @if ($chatId)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                                    Terhubung
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">
                                    <span class="h-1.5 w-1.5 rounded-full bg-gray-400" aria-hidden="true"></span>
                                    Belum terhubung
                                </span>
                            @endif
                        </div>

                        <div class="px-4 pb-4 pt-3">
                            <div class="flex items-center gap-3 rounded-lg border border-gray-200 p-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7z"/>
                                    </svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-gray-900">Penerima Telegram</p>
                                    <p class="truncate font-mono text-xs text-gray-500">
                                        @if ($maskedChatId)
                                            ID {{ $maskedChatId }}
                                        @else
                                            Belum ada chat ID
                                        @endif
                                    </p>
                                </div>
                                <button type="button" x-data=""
                                        x-on:click.prevent="$dispatch('open-modal', 'edit-recipient')"
                                        class="shrink-0 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                    {{ $chatId ? 'Ubah penerima' : 'Hubungkan Telegram' }}
                                </button>
                            </div>
                        </div>
                    </section>

                    {{-- Pemicu pesan --}}
                    <section class="rounded-xl border border-gray-200 bg-white shadow-sm" aria-labelledby="trigger-heading">
                        <div class="px-4 pt-4">
                            <h3 id="trigger-heading" class="text-sm font-semibold text-gray-900">Pemicu pesan</h3>
                        </div>

                        <form method="POST" action="{{ route('notifications.update', $device) }}">
                            @csrf
                            @method('PATCH')

                            <dl class="mt-2 divide-y divide-gray-100 border-t border-gray-100 px-4">
                                <div class="flex items-center justify-between gap-4 py-3">
                                    <div>
                                        <dt id="label-warning" class="text-sm font-medium text-gray-900">Peringatan Waspada</dt>
                                        <dd class="text-xs text-gray-500">
                                            Kirim saat status Waspada (mulai {{ $device->warning_ppm }} ppm).
                                        </dd>
                                    </div>
                                    <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                                        <input type="hidden" name="notify_on_warning" value="0">
                                        <input type="checkbox" name="notify_on_warning" value="1" role="switch"
                                               aria-labelledby="label-warning" class="peer sr-only"
                                               @checked($device->notify_on_warning)>
                                        <span class="h-6 w-11 rounded-full bg-gray-300 transition peer-checked:bg-emerald-600 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-600 peer-focus-visible:ring-offset-2 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>
                                    </label>
                                </div>

                                <div class="flex items-center justify-between gap-4 py-3">
                                    <div>
                                        <dt id="label-danger" class="text-sm font-medium text-gray-900">Peringatan Bahaya</dt>
                                        <dd class="text-xs text-gray-500">
                                            Kirim saat status Bahaya (di atas {{ $device->danger_ppm }} ppm), termasuk setelah Waspada.
                                        </dd>
                                    </div>
                                    <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                                        <input type="hidden" name="notify_on_danger" value="0">
                                        <input type="checkbox" name="notify_on_danger" value="1" role="switch"
                                               aria-labelledby="label-danger" class="peer sr-only"
                                               @checked($device->notify_on_danger)>
                                        <span class="h-6 w-11 rounded-full bg-gray-300 transition peer-checked:bg-emerald-600 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-600 peer-focus-visible:ring-offset-2 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>
                                    </label>
                                </div>
                            </dl>

                            <div class="flex items-center justify-between gap-3 border-t border-gray-100 px-4 py-3">
                                <p class="text-xs text-gray-500">
                                    Jeda per status: minimum {{ $cooldownMinutes }} menit. Bahaya tidak tertahan jeda Waspada.
                                </p>
                                <button type="submit"
                                        class="shrink-0 rounded-lg bg-sidebar px-4 py-2 text-sm font-medium text-white hover:opacity-90">
                                    Simpan perubahan
                                </button>
                            </div>
                        </form>
                    </section>
                </div>

                {{-- Kolom kanan --}}
                <div class="space-y-4 lg:col-span-2">

                    {{-- Pratinjau pesan --}}
                    <section class="rounded-xl border border-gray-200 bg-white shadow-sm" aria-labelledby="preview-heading">
                        <div class="flex items-center justify-between px-4 pt-4">
                            <h3 id="preview-heading" class="text-sm font-semibold text-gray-900">Pratinjau pesan</h3>
                            <svg class="h-4 w-4 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7z"/>
                            </svg>
                        </div>

                        <div class="px-4 pb-4 pt-2">
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-3">
                                <p class="whitespace-pre-line text-xs leading-snug text-gray-800">{{ $previewMessage }}</p>
                            </div>
                            <p class="mt-2 text-[11px] text-gray-400">Contoh pesan · tidak dikirim</p>
                        </div>
                    </section>

                    {{-- Pengiriman terakhir --}}
                    <section class="rounded-xl border border-gray-200 bg-white shadow-sm" aria-labelledby="last-delivery-heading">
                        <div class="px-4 pt-4">
                            <h3 id="last-delivery-heading" class="text-sm font-semibold text-gray-900">Pengiriman terakhir</h3>
                        </div>

                        <div class="px-4 pb-4 pt-2">
                            @if ($lastNotification === null)
                                <p class="text-sm text-gray-500">Belum ada pesan yang dikirim untuk perangkat ini.</p>
                            @else
                                @php
                                    $deliveryLabel = match ($lastNotification->status) {
                                        'sent' => 'Terkirim',
                                        'failed' => 'Gagal',
                                        default => 'Menunggu dikirim',
                                    };
                                    $deliveryClass = match ($lastNotification->status) {
                                        'sent' => 'bg-emerald-50 text-emerald-700',
                                        'failed' => 'bg-status-bahaya/10 text-status-bahaya',
                                        default => 'bg-gray-100 text-gray-600',
                                    };
                                @endphp
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-sm font-medium text-gray-900">Status {{ ucfirst($lastNotification->level->value) }}</p>
                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $deliveryClass }}">{{ $deliveryLabel }}</span>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">
                                    {{ $lastNotification->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H:i') }} WIB
                                </p>
                                @if ($lastNotification->status === 'failed' && filled($lastNotification->error))
                                    <p class="mt-2 rounded-lg bg-gray-50 p-2 text-xs text-gray-700">
                                        Alasan: {{ $lastNotification->error }}
                                    </p>
                                @endif
                            @endif
                        </div>
                    </section>
                </div>
            </div>
        </div>

        {{-- Modal Ubah penerima --}}
        <x-modal name="edit-recipient" :show="$bag->isNotEmpty()" maxWidth="md" focusable>
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900">Penerima Telegram</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Masukkan chat ID tujuan pesan untuk {{ $device->name }}. ID grup diawali tanda minus.
                </p>

                <form method="POST" action="{{ route('notifications.update', $device) }}" class="mt-5">
                    @csrf
                    @method('PATCH')

                    <label for="telegram_chat_id" class="block text-sm font-medium text-gray-700">Chat ID baru</label>
                    <input id="telegram_chat_id" name="telegram_chat_id" type="text" inputmode="numeric"
                           value="{{ old('telegram_chat_id') }}" required autocomplete="off"
                           class="mt-1 block w-full rounded-lg border-gray-300 font-mono text-sm shadow-sm focus:border-emerald-600 focus:ring-emerald-600">
                    @foreach ($bag->get('telegram_chat_id') as $message)
                        <p class="mt-1 text-xs text-status-bahaya">{{ $message }}</p>
                    @endforeach

                    <div class="mt-6 flex items-center justify-end gap-3">
                        <button type="button" x-on:click="$dispatch('close')"
                                class="text-sm text-gray-600 hover:text-gray-900">Batal</button>
                        <button type="submit"
                                class="rounded-lg bg-sidebar px-4 py-2 text-sm font-medium text-white hover:opacity-90">Simpan</button>
                    </div>
                </form>

                @if ($chatId)
                    <form method="POST" action="{{ route('notifications.update', $device) }}"
                          class="mt-5 border-t border-gray-100 pt-4">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="telegram_chat_id" value="">
                        <p class="text-xs text-gray-500">Pesan Telegram berhenti dikirim untuk perangkat ini. Alarm di perangkat tidak terpengaruh.</p>
                        <button type="submit" class="mt-2 text-sm font-medium text-status-bahaya hover:opacity-80">
                            Putuskan Telegram
                        </button>
                    </form>
                @endif
            </div>
        </x-modal>
    @endif
</x-app-layout>