<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="page-title">Broadcast WhatsApp</h2>
                <p class="page-subtitle">Kirim pengumuman serentak ke seluruh penghuni aktif yang memiliki nomor WhatsApp.</p>
            </div>
            <a href="{{ route('broadcast.history') }}" class="btn-secondary btn-sm">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Riwayat Broadcast
            </a>
        </div>
    </x-slot>

    <div class="pt-4 sm:pt-5 pb-8 sm:pb-10">
        <div class="page-container">
            <div class="mx-auto max-w-2xl">
                <div class="card">
                    <div class="card-body" x-data="{ msg: @js(old('message', '')) }">

                        @if (session('status'))
                            <div class="alert-success mb-6 flex items-center">
                                <svg class="h-5 w-5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                                <span>{{ session('status') }}</span>
                            </div>
                        @endif

                        @error('msg')
                            <div class="alert-error mb-6">{{ $message }}</div>
                        @enderror

                        <div class="alert-info mb-6 items-center justify-between">
                            <span>Target penerima saat ini:</span>
                            <span class="font-extrabold tabular">{{ $activeRecipientsCount ?? 0 }} penghuni aktif</span>
                        </div>

                        <form action="{{ route('broadcast.send') }}"
                            method="POST"
                            onsubmit="return confirmForm(event, 'Kirim pesan broadcast ini ke {{ $activeRecipientsCount ?? 0 }} penghuni aktif?', 'Ya, Kirim Broadcast')">
                            @csrf
                            <div class="form-group">
                                <div class="flex items-center justify-between">
                                    <label for="broadcast-message" class="form-label">Pesan Broadcast</label>
                                    <span class="text-xs text-stone-400 tabular" x-text="msg.length + ' karakter'"></span>
                                </div>
                                <textarea id="broadcast-message" name="message" rows="5" x-model="msg"
                                    class="mt-1 block w-full"
                                    placeholder="Tulis pengumuman atau informasi penting untuk penghuni..." required></textarea>
                                @error('message')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="mt-6 flex items-center justify-end">
                                <button type="submit" class="btn-primary" @disabled(($activeRecipientsCount ?? 0) === 0)>
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                    Kirim Sekarang
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
