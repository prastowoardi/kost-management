@php
    use App\Support\Chart;

    $revenue = $analytics['revenue'];
    $arrears = $analytics['arrears'];
    $occupancy = $analytics['occupancy'];

    $periodOptions = [3 => '3 Bulan', 6 => '6 Bulan', 12 => '12 Bulan'];

    $totalIncome = collect($revenue)->sum('income');
    $totalExpense = collect($revenue)->sum('expense');
    $avgIncome = count($revenue) > 0 ? intdiv($totalIncome, count($revenue)) : 0;

    $agingColors = [
        'not_due' => '#78716c',
        'd1_7' => '#f59e0b',
        'd8_15' => '#f97316',
        'd16_30' => '#ef4444',
        'd30_plus' => '#991b1b',
    ];

    $agingBars = collect($arrears['buckets'])
        ->map(
            fn($bucket) => [
                'label' => $bucket['label'],
                'value' => $bucket['amount'],
                'count' => $bucket['count'],
                'color' => $agingColors[$bucket['key']] ?? '#78716c',
                'meta' => $bucket['count'] === 0 ? 'Tidak ada' : $bucket['count'] . ' penghuni',
            ],
        )
        ->all();

    $revenueSeries = [
        [
            'key' => 'income',
            'label' => 'Pemasukan',
            'color' => '#0d9488',
            'values' => array_column($revenue, 'income'),
        ],
        [
            'key' => 'expense',
            'label' => 'Pengeluaran',
            'color' => '#ef4444',
            'values' => array_column($revenue, 'expense'),
        ],
    ];

    $revenueLabels = array_column($revenue, 'label');

    $overdueCount = $duePayments->filter(fn($t) => $t->days_left < 0)->count();
    $upcomingCount = $duePayments->filter(fn($t) => $t->days_left >= 0)->count();

    $occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 1) : 0;
    $complaintStatusMap = [
        'open' => ['label' => 'Terbuka', 'class' => 'badge-danger'],
        'in_progress' => ['label' => 'Diproses', 'class' => 'badge-warning'],
        'resolved' => ['label' => 'Selesai', 'class' => 'badge-success'],
        'closed' => ['label' => 'Ditutup', 'class' => 'badge-neutral'],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="page-title">{{ __('Dashboard Admin') }}</h1>
                <p class="mt-0.5 text-sm text-stone-600">Ringkasan operasional kost dan tagihan yang perlu ditindaklanjuti.</p>
            </div>

            <nav aria-label="Periode analitik" class="grid w-full grid-cols-3 rounded-xl bg-stone-200/80 p-1 sm:inline-flex sm:w-fit">
                @foreach ($periodOptions as $value => $caption)
                    <a href="{{ route('dashboard', ['months' => $value]) }}"
                        @if ($analytics['months'] === $value) aria-current="page" @endif
                        class="inline-flex min-h-[40px] items-center justify-center rounded-lg px-3 py-1.5 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 sm:min-h-[36px] {{ $analytics['months'] === $value ? 'bg-white text-brand-700 shadow-sm' : 'text-stone-600 hover:text-stone-900' }}">
                        {{ $caption }}
                    </a>
                @endforeach
            </nav>
        </div>
    </x-slot>

    {{-- Alert Notifikasi --}}
    @if (session('success') || session('error'))
        <div class="page-container mt-4">
            <div class="alert {{ session('success') ? 'alert-success' : 'alert-error' }}">
                <p class="text-sm font-semibold">{{ session('success') ?? session('error') }}</p>
            </div>
        </div>
    @endif

    <div class="pb-10 pt-5 sm:pt-6" id="dashboard-root" data-send-url="{{ route('send.reminder') }}">
        <div class="page-container space-y-6">

            {{-- BARIS 1: 4 METRIK UTAMA DALAM SATU PANEL --}}
            <section aria-label="Ringkasan statistik utama"
                class="card grid grid-cols-1 divide-y divide-stone-100 overflow-hidden sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x">
                <a href="{{ route('rooms.index') }}"
                    class="group flex flex-col justify-between p-5 transition-colors hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-500 sm:border-b sm:border-r sm:border-stone-100 lg:border-b-0 lg:border-r-0">
                    <span class="text-xs font-semibold uppercase tracking-wide text-stone-500">Kamar Terisi</span>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-2xl font-extrabold tabular text-stone-900">{{ $occupiedRooms }}</span>
                        <span class="text-sm font-medium tabular text-stone-500">dari {{ $totalRooms }} kamar</span>
                    </div>
                    <p class="mt-1.5 text-xs font-medium text-brand-700 group-hover:underline">
                        Okupansi {{ Chart::percent($occupancyRate) }}
                    </p>
                </a>

                <a href="{{ route('tenants.index') }}"
                    class="group flex flex-col justify-between p-5 transition-colors hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-500 sm:border-b sm:border-stone-100 lg:border-b-0">
                    <span class="text-xs font-semibold uppercase tracking-wide text-stone-500">Penghuni Aktif</span>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-2xl font-extrabold tabular text-stone-900">{{ $activeTenants }}</span>
                        <span class="text-sm font-medium text-stone-500">orang</span>
                    </div>
                    <p class="mt-1.5 text-xs font-medium {{ $openComplaints > 0 ? 'text-red-700' : 'text-stone-600' }}">
                        {{ $openComplaints > 0 ? $openComplaints . ' keluhan terbuka' : 'Tidak ada keluhan terbuka' }}
                    </p>
                </a>

                <a href="{{ route('finances.report') }}"
                    class="group flex flex-col justify-between p-4 transition-colors hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-500 sm:border-r sm:border-stone-100 sm:p-5 lg:border-r-0">
                    <span class="text-xs font-semibold uppercase tracking-wide text-stone-500">Lunas Bulan Ini</span>
                    <div class="mt-2 min-w-0">
                        <span class="break-words text-xl font-extrabold tabular text-stone-900 sm:text-2xl">Rp {{ number_format($paymentsThisMonth, 0, ',', '.') }}</span>
                    </div>
                    <p class="mt-1.5 text-xs font-medium text-stone-600 group-hover:underline">
                        Realisasi sewa dan deposit
                    </p>
                </a>

                <a href="#tagihan-jatuh-tempo"
                    class="group flex flex-col justify-between p-5 transition-colors hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-500">
                    <span class="text-xs font-semibold uppercase tracking-wide text-stone-500">Perlu Ditagih</span>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-2xl font-extrabold tabular {{ $pendingPayments > 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ $pendingPayments }}</span>
                        <span class="text-sm font-medium text-stone-500">penghuni</span>
                    </div>
                    <p class="mt-1.5 text-xs font-medium {{ $arrears['overdue_amount'] > 0 ? 'text-red-700' : 'text-stone-600' }}">
                        @if ($arrears['overdue_amount'] > 0)
                            Tunggakan {{ Chart::compactNumber($arrears['overdue_amount']) }} ({{ $arrears['overdue_count'] }} telat)
                        @else
                            Tidak ada tunggakan lewat tempo
                        @endif
                    </p>
                </a>
            </section>

            {{-- BARIS 2: CARD TAGIHAN TELAT & MENDEKATI JATUH TEMPO --}}
            <section id="tagihan-jatuh-tempo" aria-label="Tagihan telat dan mendekati jatuh tempo" class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="section-title">Tagihan Telat &amp; Jatuh Tempo</h2>
                        <p class="mt-0.5 text-xs text-stone-500">Menampilkan penghuni yang sudah lewat tempo maupun jatuh tempo dalam 7 hari ke depan.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($overdueCount > 0)
                            <span class="badge-danger tabular">{{ $overdueCount }} Telat</span>
                        @endif
                        @if ($upcomingCount > 0)
                            <span class="badge-warning tabular">{{ $upcomingCount }} Mendekati</span>
                        @endif
                    </div>
                </div>

                @if ($duePayments->count() > 0)
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($duePayments as $tenant)
                            @php
                                $isOverdue = $tenant->days_left < 0;
                                $isToday = $tenant->days_left == 0;
                                $roomPrice = (int) $tenant->room->price;
                                $paidForPeriod = (int) ($tenant->paid_for_period ?? 0);
                                $remainingAmount = (int) ($tenant->remaining_amount ?? $roomPrice);
                                $isPartial = $paidForPeriod > 0 && $remainingAmount > 0;
                                $statusText = $isOverdue
                                    ? 'Telat ' . abs($tenant->days_left) . ' Hari'
                                    : ($isToday ? 'Jatuh Tempo Hari Ini' : ($tenant->days_left == 1 ? 'Besok' : 'H-' . $tenant->days_left));
                            @endphp
                            <article class="card flex h-full flex-col overflow-hidden border {{ $isOverdue || $isToday ? 'border-red-200' : 'border-amber-200' }}">
                                <div class="flex flex-col gap-2 border-b px-4 py-3.5 sm:flex-row sm:items-start sm:justify-between sm:gap-3 sm:px-5 {{ $isOverdue || $isToday ? 'border-red-100 bg-red-50/70' : 'border-amber-100 bg-amber-50/70' }}">
                                    <div class="min-w-0">
                                        <h3 class="truncate text-sm font-bold text-stone-900">{{ $tenant->name }}</h3>
                                        <p class="mt-0.5 text-xs text-stone-600">
                                            Kamar {{ $tenant->room->room_number }} &middot; Jatuh tempo {{ $tenant->calculated_due_date->format('d M Y') }}
                                        </p>
                                    </div>
                                    <span class="w-fit shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide {{ $isOverdue ? 'bg-red-600 text-white' : ($isToday ? 'bg-red-100 text-red-800 ring-1 ring-red-200' : 'bg-amber-100 text-amber-800 ring-1 ring-amber-200') }}">
                                        {{ $statusText }}
                                    </span>
                                </div>

                                <div class="flex flex-1 flex-col justify-between gap-4 p-5">
                                    <div>
                                        <p class="text-xs font-medium text-stone-500">
                                            {{ $isPartial ? 'Sisa Tagihan' : 'Sewa Bulanan' }}
                                        </p>
                                        <p class="mt-0.5 text-xl font-extrabold tabular {{ $isOverdue || $isToday ? 'text-red-700' : 'text-stone-900' }}">
                                            Rp {{ number_format($remainingAmount, 0, ',', '.') }}
                                        </p>
                                        @if ($isPartial)
                                            <p class="mt-1 text-xs text-stone-600">
                                                Sudah dibayar Rp {{ number_format($paidForPeriod, 0, ',', '.') }} dari Rp {{ number_format($roomPrice, 0, ',', '.') }}
                                            </p>
                                        @endif
                                    </div>

                                    <button type="button"
                                        data-id="{{ $tenant->id }}"
                                        data-name="{{ $tenant->name }}"
                                        data-due="{{ $tenant->calculated_due_date->format('d M Y') }}"
                                        data-days="{{ $tenant->days_left }}"
                                        class="send-wa-btn inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl px-4 text-xs font-semibold text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 {{ $isOverdue || $isToday ? 'bg-red-600 hover:bg-red-700 focus-visible:ring-red-500' : 'bg-brand-600 hover:bg-brand-700 focus-visible:ring-brand-500' }}">
                                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.438 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/>
                                        </svg>
                                        {{ $isOverdue || $isToday ? 'Tagih WA Sekarang' : 'Kirim Reminder WA' }}
                                    </button>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="flex flex-col items-start justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/70 px-5 py-4 sm:flex-row sm:items-center">
                        <div>
                            <p class="text-sm font-semibold text-emerald-900">Semua tagihan aman</p>
                            <p class="mt-0.5 text-xs text-emerald-800">Tidak ada penghuni yang telat bayar atau jatuh tempo dalam 7 hari ke depan.</p>
                        </div>
                        <a href="{{ route('payments.index') }}" class="btn-secondary btn-sm shrink-0">
                            Lihat Pembayaran
                        </a>
                    </div>
                @endif
            </section>

            {{-- BARIS 3: TREN PENDAPATAN (8) + UMUR TUNGGAKAN (4) --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <section class="card overflow-hidden lg:col-span-8">
                    <div class="card-header">
                        <div>
                            <h2 class="section-title">Pemasukan vs Pengeluaran {{ $analytics['months'] }} Bulan Terakhir</h2>
                            <p class="mt-0.5 text-xs text-stone-500">Perbandingan arus kas bulanan dalam periode terpilih.</p>
                        </div>
                        <a href="{{ route('finances.report') }}" class="btn-secondary btn-sm">
                            Lihat Laporan
                        </a>
                    </div>

                    <div class="card-body">
                        <div class="mb-5 grid grid-cols-2 gap-4 border-b border-stone-100 pb-4 sm:grid-cols-3">
                            <div>
                                <p class="text-xs font-medium text-stone-500">Total Pemasukan</p>
                                <p class="mt-0.5 text-lg font-extrabold tabular text-brand-700">{{ Chart::compactNumber($totalIncome) }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-medium text-stone-500">Total Pengeluaran</p>
                                <p class="mt-0.5 text-lg font-extrabold tabular text-red-700">{{ Chart::compactNumber($totalExpense) }}</p>
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <p class="text-xs font-medium text-stone-500">Rata-rata / Bulan</p>
                                <p class="mt-0.5 text-lg font-extrabold tabular text-stone-900">{{ Chart::compactNumber($avgIncome) }}</p>
                            </div>
                        </div>

                        <x-charts.trend :series="$revenueSeries" :labels="$revenueLabels" :height="250" />
                    </div>
                </section>

                <section class="card overflow-hidden lg:col-span-4">
                    <div class="card-header">
                        <div>
                            <h2 class="section-title">Umur Tunggakan</h2>
                            <p class="mt-0.5 text-xs text-stone-500">Sisa tagihan berdasarkan lama keterlambatan.</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-extrabold tabular {{ $arrears['overdue_amount'] > 0 ? 'text-red-700' : 'text-emerald-700' }}">
                                {{ Chart::compactNumber($arrears['overdue_amount']) }}
                            </p>
                            <p class="text-[11px] text-stone-500">{{ $arrears['overdue_count'] }} lewat tempo</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <x-charts.bars :bars="$agingBars" :compact="true" empty-text="Tidak ada tunggakan aktif saat ini." />
                    </div>
                </section>
            </div>

            {{-- BARIS 4: KOMPOSISI KAMAR (4) + TREN OKUPANSI (8) --}}
            @include('dashboard.analytics')

            {{-- BARIS 5: AKTIVITAS TERBARU --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                {{-- Pembayaran Terbaru --}}
                <section class="card overflow-hidden">
                    <div class="card-header">
                        <div>
                            <h2 class="section-title">Pembayaran Terbaru</h2>
                            <p class="mt-0.5 text-xs text-stone-500">5 transaksi pemasukan sewa dan deposit terakhir.</p>
                        </div>
                        <a href="{{ route('payments.index') }}" class="btn-secondary btn-sm">
                            Semua Pembayaran
                        </a>
                    </div>
                    <div class="divide-y divide-stone-100">
                        @forelse ($recentPayments as $finance)
                            <div class="flex items-center justify-between gap-4 px-5 py-3.5 transition-colors hover:bg-stone-50">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-stone-900">{{ $finance->description ?? 'Pembayaran Sewa' }}</p>
                                    <p class="mt-0.5 text-xs text-stone-500">{{ $finance->transaction_date->format('d M Y') }}</p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="text-sm font-bold tabular text-stone-900">Rp {{ number_format($finance->amount, 0, ',', '.') }}</p>
                                    <span class="text-[11px] font-semibold text-emerald-700">Lunas</span>
                                </div>
                            </div>
                        @empty
                            <div class="px-6 py-10 text-center">
                                <p class="text-sm font-medium text-stone-700">Belum ada pembayaran tercatat</p>
                                <p class="mt-1 text-xs text-stone-500">Catat pembayaran sewa pertama untuk mulai melihat riwayat di sini.</p>
                                <a href="{{ route('payments.index') }}" class="btn-secondary btn-sm mt-3">Kelola Pembayaran</a>
                            </div>
                        @endforelse
                    </div>
                </section>

                {{-- Keluhan Terbaru --}}
                <section class="card overflow-hidden">
                    <div class="card-header">
                        <div>
                            <h2 class="section-title">Keluhan Terbaru</h2>
                            <p class="mt-0.5 text-xs text-stone-500">5 laporan terbaru dari penghuni.</p>
                        </div>
                        <a href="{{ route('complaints.index') }}" class="btn-secondary btn-sm">
                            Semua Keluhan
                        </a>
                    </div>
                    <div class="divide-y divide-stone-100">
                        @forelse ($recentComplaints as $complaint)
                            @php
                                $statusMeta = $complaintStatusMap[$complaint->status] ?? ['label' => ucfirst(str_replace('_', ' ', $complaint->status)), 'class' => 'badge-neutral'];
                            @endphp
                            <div class="flex items-start justify-between gap-4 px-5 py-3.5 transition-colors hover:bg-stone-50">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-stone-900">{{ $complaint->title }}</p>
                                    <p class="mt-0.5 text-xs text-stone-500">
                                        {{ $complaint->tenant->name ?? 'Penghuni' }} &middot; Kamar {{ $complaint->room->room_number ?? '-' }}
                                    </p>
                                </div>
                                <span class="{{ $statusMeta['class'] }} shrink-0">{{ $statusMeta['label'] }}</span>
                            </div>
                        @empty
                            <div class="px-6 py-10 text-center">
                                <p class="text-sm font-medium text-stone-700">Belum ada keluhan masuk</p>
                                <p class="mt-1 text-xs text-stone-500">Laporan kerusakan atau permintaan penghuni akan muncul di daftar ini.</p>
                                <a href="{{ route('complaints.index') }}" class="btn-secondary btn-sm mt-3">Buka Keluhan</a>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

        </div>
    </div>

    @push('scripts')
        @vite('resources/js/pages/dashboard.js')
    @endpush
</x-app-layout>
