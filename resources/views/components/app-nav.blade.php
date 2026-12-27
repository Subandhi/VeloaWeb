@props(['active' => null])

@php
    $items = [
        ['route' => 'dashboard', 'label' => 'Beranda', 'match' => 'dashboard'],
        ['route' => 'goal.index', 'label' => 'Target Saya', 'match' => 'goal.*'],
        ['route' => 'gap.index', 'label' => 'Jarak ke Target', 'match' => 'gap.*'],
        ['route' => 'journey.index', 'label' => 'Perjalanan Latihan', 'match' => 'journey.*'],
        ['route' => 'today.index', 'label' => 'Latihan Hari Ini', 'match' => 'today.*'],
        ['route' => 'log.index', 'label' => 'Catat Aktivitas', 'match' => 'log.*'],
    ];
@endphp

<header class="sticky top-0 z-30 border-b border-line bg-white/95 backdrop-blur">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-5 py-3 sm:px-6">
        <div class="flex min-w-0 items-center gap-6">
            <x-brand-logo :href="route('dashboard')" size="md" />

            <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi aplikasi">
                @foreach ($items as $item)
                    @php $isActive = $active === $item['match'] || request()->routeIs($item['match']); @endphp
                    <a href="{{ route($item['route']) }}"
                       @if ($isActive) aria-current="page" @endif
                       class="rounded-lg px-3 py-2 text-sm font-medium transition
                              {{ $isActive ? 'bg-tint text-primary-deep' : 'text-body hover:bg-tint hover:text-primary-deep' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </div>

        <div class="flex items-center gap-2 sm:gap-3">
            <span class="hidden max-w-[10rem] truncate text-sm text-muted xl:inline">{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-button type="submit" variant="secondary" size="sm">Keluar</x-button>
            </form>
        </div>
    </div>

    {{-- Navigasi layar kecil --}}
    <nav class="flex gap-1 overflow-x-auto border-t border-line px-4 py-2 lg:hidden" aria-label="Navigasi aplikasi (layar kecil)">
        @foreach ($items as $item)
            @php $isActive = $active === $item['match'] || request()->routeIs($item['match']); @endphp
            <a href="{{ route($item['route']) }}"
               @if ($isActive) aria-current="page" @endif
               class="shrink-0 whitespace-nowrap rounded-lg px-3 py-2 text-center text-sm font-medium transition
                      {{ $isActive ? 'bg-tint text-primary-deep' : 'text-body hover:bg-tint' }}">
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>
</header>
