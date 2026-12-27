<x-layouts.app :title="$sesi ? $sesi->tujuan_sesi.' — Detail Sesi — Veloa' : 'Detail Sesi — Veloa'" description="Detail sesi latihan hari ini beserta tujuan, durasi, panduan intensitas, tips, dan instruksi latihan.">
    <x-app-nav active="today.*" />

    <main class="mx-auto max-w-5xl px-5 py-8 sm:px-6 sm:py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="label-caps text-primary">Veloa Today</p>
                <h1 class="mt-2 text-2xl font-bold text-ink sm:text-3xl">Detail Sesi Latihan</h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-body">
                    Baca tujuan, durasi, panduan intensitas, serta instruksi latihan sebelum memulai sesi.
                </p>
            </div>

            <x-button href="{{ route('today.index') }}" variant="secondary" size="sm">
                Kembali ke Latihan Hari Ini
            </x-button>
        </div>

        @if ($sesi === null)
            <section class="mt-6 rounded-[16px] border border-line bg-white p-6 shadow-card sm:p-8" data-detail-unavailable>
                <h2 class="text-lg font-bold text-ink">{{ $judulDetail }}</h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-body">{{ $pesanDetail }}</p>

                <div class="mt-5 flex flex-wrap gap-3">
                    <x-button href="{{ route('today.index') }}" variant="primary" size="sm">
                        Kembali ke Latihan Hari Ini
                    </x-button>
                    <x-button href="{{ route('journey.index') }}" variant="secondary" size="sm">
                        Ke Perjalanan Latihan
                    </x-button>
                </div>
            </section>
        @else
            <section class="mt-6 rounded-[16px] border border-line bg-white p-5 shadow-card sm:p-7" data-detail-sesi="{{ $sesi->id_sesi }}">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-tint px-2.5 py-0.5 text-xs font-semibold text-primary-deep">
                        {{ $sesi->fase }} · Minggu {{ $sesi->minggu_ke }}
                    </span>
                    <span class="numeric text-xs font-medium text-muted">
                        {{ $sesi->tanggal_sesi->translatedFormat('l, d F Y') }}
                    </span>
                </div>

                <h2 class="mt-2 text-xl font-bold text-ink sm:text-2xl">{{ $sesi->tujuan_sesi }}</h2>

                <x-today-session-details :sesi="$sesi" />

                <div class="mt-6 flex flex-wrap gap-3 border-t border-line pt-5">
                    <x-button href="{{ route('log.index', ['sesi' => $sesi->id_sesi]) }}" variant="primary" size="sm">
                        Catat Aktivitas
                    </x-button>
                    <x-button href="{{ route('today.index') }}" variant="secondary" size="sm">
                        Kembali ke Latihan Hari Ini
                    </x-button>
                    <x-button href="{{ route('journey.index') }}" variant="secondary" size="sm">
                        Perjalanan Latihan
                    </x-button>
                </div>
            </section>
        @endif
    </main>
</x-layouts.app>
