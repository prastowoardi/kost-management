@php
    $trendLabels = array_column($monthlyTrend, 'month');
    $trendSeries = [
        [
            'key' => 'income',
            'label' => 'Pemasukan',
            'color' => '#0d9488',
            'values' => array_column($monthlyTrend, 'income'),
        ],
        [
            'key' => 'expense',
            'label' => 'Pengeluaran',
            'color' => '#ef4444',
            'values' => array_column($monthlyTrend, 'expense'),
        ],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="page-title">{{ __('Dashboard Keuangan') }}</h1>
                <p class="mt-0.5 text-sm text-stone-600">Ringkasan arus kas bulan ini, tahun berjalan, dan 12 bulan terakhir.</p>
            </div>
            <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto sm:flex-wrap">
                <a href="{{ route('finances.index') }}" class="btn-secondary btn-sm">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                    Pencatatan
                </a>
                <a href="{{ route('finances.report') }}" class="btn-secondary btn-sm">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Laporan
                </a>
                <a href="{{ route('finances.create') }}" class="btn-primary btn-sm col-span-2 sm:col-auto">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Transaksi
                </a>
            </div>
        </div>
    </x-slot>

    <div class="page-container space-y-6 pb-10 pt-5 sm:pt-6">

        {{-- BARIS 1: RINGKASAN BULAN INI & TAHUN INI --}}
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <section class="card overflow-hidden">
                <div class="card-header">
                    <div>
                        <h2 class="section-title">Bulan Ini</h2>
                        <p class="mt-0.5 text-xs text-stone-500">{{ now()->format('F Y') }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 divide-y divide-stone-100 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                    <div class="min-w-0 p-4 sm:p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Pemasukan</p>
                        <p class="mt-1.5 break-words text-lg font-extrabold tabular text-emerald-700 sm:text-base xl:text-lg">
                            Rp {{ number_format($monthlyIncome, 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="min-w-0 p-4 sm:p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Pengeluaran</p>
                        <p class="mt-1.5 break-words text-lg font-extrabold tabular text-red-700 sm:text-base xl:text-lg">
                            Rp {{ number_format($monthlyExpense, 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="min-w-0 p-4 sm:p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Saldo</p>
                        <p class="mt-1.5 break-words text-lg font-extrabold tabular sm:text-base xl:text-lg {{ $monthlyBalance >= 0 ? 'text-brand-700' : 'text-red-700' }}">
                            Rp {{ number_format($monthlyBalance, 0, ',', '.') }}
                        </p>
                    </div>
                </div>
            </section>

            <section class="card overflow-hidden">
                <div class="card-header">
                    <div>
                        <h2 class="section-title">Tahun Ini</h2>
                        <p class="mt-0.5 text-xs text-stone-500">Akumulasi {{ now()->year }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 divide-y divide-stone-100 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                    <div class="min-w-0 p-4 sm:p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Pemasukan</p>
                        <p class="mt-1.5 break-words text-lg font-extrabold tabular text-emerald-700 sm:text-base xl:text-lg">
                            Rp {{ number_format($ytdIncome, 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="min-w-0 p-4 sm:p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Pengeluaran</p>
                        <p class="mt-1.5 break-words text-lg font-extrabold tabular text-red-700 sm:text-base xl:text-lg">
                            Rp {{ number_format($ytdExpense, 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="min-w-0 p-4 sm:p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Saldo</p>
                        <p class="mt-1.5 break-words text-lg font-extrabold tabular sm:text-base xl:text-lg {{ $ytdBalance >= 0 ? 'text-brand-700' : 'text-red-700' }}">
                            Rp {{ number_format($ytdBalance, 0, ',', '.') }}
                        </p>
                    </div>
                </div>
            </section>
        </div>

        {{-- BARIS 2: GRAFIK TREN (8) + TRANSAKSI TERBARU (4) --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <section class="card overflow-hidden lg:col-span-8">
                <div class="card-header">
                    <div>
                        <h2 class="section-title">Tren Arus Kas 12 Bulan Terakhir</h2>
                        <p class="mt-0.5 text-xs text-stone-500">Perbandingan pemasukan dan pengeluaran per bulan.</p>
                    </div>
                    <a href="{{ route('finances.report') }}" class="btn-secondary btn-sm">
                        Buka Laporan
                    </a>
                </div>
                <div class="card-body">
                    <x-charts.trend :series="$trendSeries" :labels="$trendLabels" :height="280" />
                </div>
            </section>

            <section class="card flex flex-col overflow-hidden lg:col-span-4">
                <div class="card-header">
                    <div>
                        <h2 class="section-title">Transaksi Terbaru</h2>
                        <p class="mt-0.5 text-xs text-stone-500">10 catatan terakhir.</p>
                    </div>
                    <a href="{{ route('finances.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">
                        Semua
                    </a>
                </div>

                <div class="sidebar-scroll max-h-[360px] flex-1 divide-y divide-stone-100 overflow-y-auto">
                    @forelse ($recentTransactions as $transaction)
                        <div class="flex items-start justify-between gap-3 px-5 py-3.5 transition-colors hover:bg-stone-50">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-stone-900">{{ $transaction->description }}</p>
                                <p class="mt-0.5 text-xs text-stone-500">
                                    {{ $transaction->category }} &middot; {{ $transaction->transaction_date->format('d M Y') }}
                                </p>
                            </div>
                            <p class="shrink-0 text-sm font-bold tabular {{ $transaction->type == 'income' ? 'text-emerald-700' : 'text-red-700' }}">
                                {{ $transaction->type == 'income' ? '+' : '-' }} Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                            </p>
                        </div>
                    @empty
                        <div class="px-6 py-10 text-center">
                            <p class="text-sm font-medium text-stone-700">Belum ada transaksi</p>
                            <p class="mt-1 text-xs text-stone-500">Catat pemasukan atau pengeluaran pertama untuk mulai memantau arus kas.</p>
                            <a href="{{ route('finances.create') }}" class="btn-secondary btn-sm mt-3">Catat Transaksi</a>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- BARIS 3: RINCIAN BULANAN --}}
        <section class="card overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="section-title">Rincian Bulanan (12 Bulan Terakhir)</h2>
                    <p class="mt-0.5 text-xs text-stone-500">Angka pemasukan, pengeluaran, dan selisih saldo tiap bulan.</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-max w-full">
                    <thead>
                        <tr>
                            <th>Bulan</th>
                            <th class="text-right">Pemasukan</th>
                            <th class="text-right">Pengeluaran</th>
                            <th class="text-right">Saldo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($monthlyTrend as $trend)
                            <tr>
                                <td class="font-semibold text-stone-900">{{ $trend['month'] }}</td>
                                <td class="text-right font-semibold tabular text-emerald-700">
                                    Rp {{ number_format($trend['income'], 0, ',', '.') }}
                                </td>
                                <td class="text-right font-semibold tabular text-red-700">
                                    Rp {{ number_format($trend['expense'], 0, ',', '.') }}
                                </td>
                                <td class="text-right font-bold tabular {{ $trend['balance'] >= 0 ? 'text-brand-700' : 'text-red-700' }}">
                                    Rp {{ number_format($trend['balance'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

    </div>

    @push('scripts')
        @vite('resources/js/charts.js')
    @endpush
</x-app-layout>
