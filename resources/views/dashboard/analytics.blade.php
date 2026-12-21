@php
    use App\Support\Chart;

    $occupancy = $analytics['occupancy'];

    $roomSlices = [
        ['label' => 'Terisi', 'value' => $occupancy['occupied_rooms'], 'color' => '#0d9488'],
        ['label' => 'Tersedia', 'value' => $occupancy['available_rooms'], 'color' => '#5eead4'],
        ['label' => 'Perbaikan', 'value' => $occupancy['maintenance_rooms'], 'color' => '#f59e0b'],
    ];

    $occupancySeries = [
        [
            'key' => 'rate',
            'label' => 'Tingkat Okupansi',
            'color' => '#0d9488',
            'values' => array_column($occupancy['points'], 'rate'),
        ],
    ];
@endphp

<div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
    {{-- KOMPOSISI KAMAR --}}
    <section class="card overflow-hidden lg:col-span-4">
        <div class="card-header">
            <div>
                <h2 class="section-title">Komposisi Kamar</h2>
                <p class="mt-0.5 text-xs text-stone-500">Distribusi status kamar saat ini.</p>
            </div>
        </div>
        <div class="card-body">
            <x-charts.donut :slices="$roomSlices" center-label="Okupansi" :center-value="Chart::percent($occupancy['occupancy_rate'])"
                :size="152" :stacked="true" empty-text="Belum ada data kamar." />

            <div class="mt-4 flex items-center justify-between border-t border-stone-100 pt-4">
                <div>
                    <p class="text-xs font-medium text-stone-500">Potensi Sewa / Bulan</p>
                    <p class="text-[11px] text-stone-500">Dari {{ $occupancy['occupied_rooms'] }} kamar terisi</p>
                </div>
                <p class="text-base font-extrabold tabular text-stone-900">{{ Chart::rupiah($occupancy['occupied_revenue']) }}</p>
            </div>
        </div>
    </section>

    {{-- TREN OKUPANSI --}}
    <section class="card overflow-hidden lg:col-span-8">
        <div class="card-header">
            <div>
                <h2 class="section-title">Tren Okupansi</h2>
                <p class="mt-0.5 text-xs text-stone-500">Persentase kamar terisi tiap bulan.</p>
            </div>
            <div class="text-right">
                <p class="text-base font-extrabold tabular text-brand-700">{{ Chart::percent($occupancy['occupancy_rate']) }}</p>
                <p class="text-[11px] text-stone-500">saat ini</p>
            </div>
        </div>
        <div class="card-body">
            <x-charts.trend :series="$occupancySeries" :labels="array_column($occupancy['points'], 'label')" format="percent" :height="240" />
        </div>
    </section>
</div>

@push('scripts')
    @vite('resources/js/charts.js')
@endpush
