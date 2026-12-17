<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="page-title">{{ __('Buat Kwitansi Manual') }}</h2>
                <p class="page-subtitle">Data akan disimpan ke riwayat dan langsung siap dicetak atau diunduh.</p>
            </div>
            <a href="{{ route('admin.receipt.history') }}" class="btn-secondary btn-sm">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Riwayat Kwitansi
            </a>
        </div>
    </x-slot>

    <div class="page-container pt-4 sm:pt-5 pb-8 sm:pb-10">
        <div class="mx-auto max-w-2xl">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('admin.receipt.store') }}" method="POST" class="space-y-5" data-disable-on-submit="Membuat kwitansi...">
                        @csrf

                        <div class="form-group">
                            <label for="tenant_name" class="form-label">Nama Penyewa</label>
                            <input type="text" id="tenant_name" name="tenant_name" value="{{ old('tenant_name') }}" required
                                placeholder="Contoh: Sarah Ananda"
                                class="mt-1 block w-full">
                            @error('tenant_name')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div class="form-group">
                                <label for="room_number" class="form-label">No. Kamar</label>
                                <input type="text" id="room_number" name="room_number" value="{{ old('room_number') }}" required
                                    placeholder="Contoh: 01"
                                    class="mt-1 block w-full">
                                @error('room_number')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="period" class="form-label">Periode</label>
                                <input type="month" id="period" name="period" required value="{{ old('period', date('Y-m')) }}"
                                    class="mt-1 block w-full cursor-pointer">
                                @error('period')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="invoice_number" class="form-label">Nomor Invoice</label>
                            <input type="text" id="invoice_number" name="invoice_number" required
                                value="{{ old('invoice_number', $newInvoiceNumber) }}"
                                readonly
                                class="mt-1 block w-full cursor-not-allowed bg-stone-100 font-mono text-stone-500">
                            <p class="form-hint">Nomor invoice dibuat otomatis oleh sistem.</p>
                            @error('invoice_number')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="total_amount" class="form-label">Total Diterima (Rp)</label>
                            <input type="number" id="total_amount" name="total_amount" value="{{ old('total_amount') }}" required min="1"
                                placeholder="1500000"
                                class="mt-1 block w-full tabular">
                            @error('total_amount')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-stone-100 pt-5">
                            <a href="{{ route('admin.receipt.history') }}" class="btn-secondary">
                                Batal
                            </a>
                            <button type="submit" class="btn-primary">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                Simpan & Buat Kwitansi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
