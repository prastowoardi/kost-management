@props(['reset' => null, 'cols' => 'lg:grid-cols-4'])

<div {{ $attributes->merge(['class' => 'card p-4']) }}>
    <div class="grid grid-cols-1 sm:grid-cols-2 {{ $cols }} gap-4">
        {{ $slot }}
    </div>

    @if($reset)
        <div class="mt-4 flex flex-col gap-2 border-t border-stone-100 pt-4 sm:flex-row sm:flex-wrap sm:items-center">
            <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                <button type="submit" class="btn-primary btn-sm">
                    Terapkan Filter
                </button>
                <a href="{{ $reset }}" class="btn-secondary btn-sm">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    Reset
                </a>
            </div>
            @isset($extra)
                <div class="w-full sm:ml-auto sm:w-auto">{{ $extra }}</div>
            @endisset
        </div>
    @else
        @isset($extra)
            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-stone-100 pt-4">
                <div class="w-full sm:ml-auto sm:w-auto">{{ $extra }}</div>
            </div>
        @endisset
    @endif
</div>
