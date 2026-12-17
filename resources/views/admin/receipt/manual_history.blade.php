<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">
                {{ __('Riwayat Kwitansi Manual') }}
            </h2>
            <a href="{{ route('admin.receipt.create') }}" class="btn-primary btn-sm">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Buat Baru
            </a>
        </div>
    </x-slot>

    <div class="pt-4 sm:pt-5 pb-8 sm:pb-10"
        x-data="{ openDetail: false, selectedReceipt: {} }"
        @keydown.escape.window="openDetail = false">
        <div class="page-container space-y-6">

            <form method="GET" action="{{ route('admin.receipt.history') }}">
                <x-filter-panel reset="{{ route('admin.receipt.history') }}">
                    <x-filter-input name="search" label="Cari" placeholder="Nama penyewa atau invoice..." />
                    <x-filter-date name="period" label="Periode" type="month" />
                    <x-filter-input name="amount_min" label="Nominal Min" placeholder="Rp 0" />
                    <x-filter-input name="amount_max" label="Nominal Max" placeholder="Rp 9.999.999" />
                </x-filter-panel>
            </form>

            <div class="card overflow-hidden">
                <div class="card-body">
                    <div class="overflow-x-auto">
                        <table class="min-w-max w-full">
                            <thead>
                                <tr>
                                    <th>No. Invoice</th>
                                    <th>Nama Penyewa</th>
                                    <th>Kamar</th>
                                    <th>Periode</th>
                                    <th>Total Diterima</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($receipts as $receipt)
                                    <tr>
                                        <td class="font-semibold text-stone-900 tabular">{{ $receipt->invoice_number ?? '-' }}</td>
                                        <td class="font-medium text-stone-700">{{ $receipt->tenant_name ?? '-' }}</td>
                                        <td class="text-stone-600">Kamar {{ $receipt->room_number ?? '-' }}</td>
                                        <td class="text-stone-600">
                                            {{ $receipt->period ? \Carbon\Carbon::parse($receipt->period)->translatedFormat('F Y') : '-' }}
                                        </td>
                                        <td class="font-bold text-brand-700 tabular">
                                            Rp {{ number_format($receipt->total_amount ?? 0, 0, ',', '.') }}
                                        </td>
                                        <td class="text-center">
                                            <button type="button"
                                                @click="
                                                    selectedReceipt = @js([
                                                        'invoice_number' => $receipt->invoice_number,
                                                        'tenant_name' => $receipt->tenant_name,
                                                        'room_number' => $receipt->room_number,
                                                        'period' => $receipt->period ? \Carbon\Carbon::parse($receipt->period)->translatedFormat('F Y') : '-',
                                                        'total_amount' => 'Rp ' . number_format($receipt->total_amount ?? 0, 0, ',', '.'),
                                                        'render_url' => route('admin.receipt.print', $receipt) . '?hide_buttons=1',
                                                    ]);
                                                    openDetail = true;
                                                "
                                                class="btn-secondary btn-sm">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                Lihat Kwitansi
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="!whitespace-normal">
                                            <div class="empty-state">
                                                <svg class="h-10 w-10 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                <p class="mt-3 text-sm font-medium text-stone-500">Belum ada riwayat kwitansi manual.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <x-pagination :paginator="$receipts" />
                </div>
            </div>

            <div class="fixed inset-0 z-50 overflow-y-auto" x-show="openDetail" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
                <div class="fixed inset-0 bg-stone-900/40 backdrop-blur-sm transition-opacity" @click="openDetail = false"></div>

                <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                    <div class="relative transform overflow-hidden rounded-3xl border border-stone-100 bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-xl" @click.away="openDetail = false">

                        <div class="flex items-center justify-between border-b border-stone-100 bg-stone-50 px-6 py-4">
                            <div>
                                <span class="rounded-md bg-brand-100 px-2 py-0.5 text-[10px] font-black uppercase tracking-wider text-brand-800">Serrata Kost</span>
                                <h3 class="mt-0.5 flex items-center gap-2 text-sm font-black text-stone-800">
                                    <span>Detail Kwitansi</span>
                                    <span class="rounded-md border border-stone-200 bg-stone-100 px-2 py-0.5 font-mono text-xs tracking-wider text-stone-600 shadow-inner"
                                        x-text="selectedReceipt.invoice_number">
                                    </span>
                                </h3>
                            </div>
                            <button type="button" @click="openDetail = false" aria-label="Tutup modal" class="rounded-lg p-1.5 text-stone-400 transition hover:bg-stone-200/60 hover:text-stone-700">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <div class="space-y-6 bg-white p-6">
                            <div class="w-full overflow-hidden rounded-2xl border border-dashed border-stone-300 bg-stone-50 p-2 shadow-inner">
                                <iframe :src="selectedReceipt.render_url" id="receiptIframe" class="h-96 w-full rounded-xl border-none bg-white" scrolling="yes"></iframe>
                            </div>

                            <div class="grid grid-cols-2 gap-4 rounded-2xl bg-stone-50 p-4 text-xs">
                                <div>
                                    <span class="block font-bold uppercase text-stone-400">Penyewa</span>
                                    <span class="mt-0.5 block text-sm font-extrabold text-stone-800" x-text="selectedReceipt.tenant_name"></span>
                                </div>
                                <div>
                                    <span class="block font-bold uppercase text-stone-400">No. Kamar</span>
                                    <span class="mt-0.5 block text-sm font-extrabold text-stone-800" x-text="'Kamar ' + selectedReceipt.room_number"></span>
                                </div>
                                <div>
                                    <span class="block font-bold uppercase text-stone-400">Periode Sewa</span>
                                    <span class="mt-0.5 block text-sm font-medium text-stone-700" x-text="selectedReceipt.period"></span>
                                </div>
                                <div>
                                    <span class="block font-bold uppercase text-stone-400">Total Dibayar</span>
                                    <span class="mt-0.5 block text-sm font-extrabold text-brand-600 tabular" x-text="selectedReceipt.total_amount"></span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between border-t border-stone-100 bg-stone-50 px-6 py-4">
                            <button type="button"
                                @click="document.getElementById('receiptIframe').contentWindow.postMessage('trigger-download-image', '*')"
                                class="btn-primary btn-sm">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                Download Kwitansi
                            </button>
                            <button type="button" @click="openDetail = false" class="btn-secondary btn-sm">
                                Tutup
                            </button>
                        </div>

                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>