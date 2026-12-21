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
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('finances.index') }}" class="btn-secondary btn-sm min-h-[38px]">
                    Pencatatan
                </a>
                <a href="{{ route('finances.report') }}" class="btn-secondary btn-sm min-h-[38px]">
                    Laporan PDF
                </a>
                <a href="{{ route('finances.create') }}" class="btn-primary btn-sm min-h-[38px]">
                    Catat Transaksi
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
                    <div class="p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Pemasukan</p>
                        <p class="mt-1.5 text-lg font-extrabold tabular text-emerald-700 xl:text-xl">
                            Rp {{ number_format($monthlyIncome, 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Pengeluaran</p>
                        <p class="mt-1.5 text-lg font-extrabold tabular text-red-700 xl:text-xl">
                            Rp {{ number_format($monthlyExpense, 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Saldo</p>
                        <p class="mt-1.5 text-lg font-extrabold tabular xl:text-xl {{ $monthlyBalance >= 0 ? 'text-brand-700' : 'text-red-700' }}">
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
                    <div class="p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Pemasukan</p>
                        <p class="mt-1.5 text-lg font-extrabold tabular text-emerald-700 xl:text-xl">
                            Rp {{ number_format($ytdIncome, 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Pengeluaran</p>
                        <p class="mt-1.5 text-lg font-extrabold tabular text-red-700 xl:text-xl">
                            Rp {{ number_format($ytdExpense, 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Saldo</p>
                        <p class="mt-1.5 text-lg font-extrabold tabular xl:text-xl {{ $ytdBalance >= 0 ? 'text-brand-700' : 'text-red-700' }}">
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
                    <a href="{{ route('finances.report') }}" class="btn-secondary btn-sm min-h-[36px]">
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
                            <a href="{{ route('finances.create') }}" class="btn-secondary btn-sm mt-3 min-h-[40px]">Catat Transaksi</a>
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
