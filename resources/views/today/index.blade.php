<x-layouts.app title="Latihan Hari Ini — Veloa" description="Lihat sesi latihan yang dijadwalkan hari ini beserta tujuan, durasi, panduan intensitas, tips, dan instruksi latihan.">
    <x-app-nav active="today.*" />

    <main class="mx-auto max-w-5xl px-5 py-8 sm:px-6 sm:py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="label-caps text-primary">Veloa Today</p>
                <h1 class="mt-2 text-2xl font-bold text-ink sm:text-3xl">Latihan Hari Ini</h1>
                <p class="numeric mt-2 text-sm font-medium text-body">{{ $tanggalHariIni->translatedFormat('l, d F Y') }}</p>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-body">
                    Lihat sesi yang dijadwalkan pada hari ini, baca detail latihannya, lalu lanjutkan
                    ke pencatatan aktivitas dari sesi tersebut.
                </p>
            </div>

            <x-button href="{{ route('journey.index') }}" variant="secondary" size="sm">
                Perjalanan Latihan
            </x-button>
        </div>

        @if ($daftarSesi->isEmpty())
            <section class="mt-6 rounded-[16px] border border-line bg-white p-6 shadow-card sm:p-8" data-empty-today>
                <h2 class="text-lg font-bold text-ink">Belum ada sesi latihan hari ini</h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-body">
                    Tidak ada sesi latihan yang dijadwalkan pada hari ini. Kamu tetap dapat kembali
                    ke menu latihan untuk melihat rencana atau jadwal berikutnya.
                </p>

                <div class="mt-5 flex flex-wrap gap-3">
                    <x-button href="{{ route('journey.index') }}" variant="primary" size="sm">
                        Kembali ke Perjalanan Latihan
                    </x-button>
                    <x-button href="{{ route('dashboard') }}" variant="secondary" size="sm">
                        Ke Beranda
                    </x-button>
                </div>
            </section>
        @else
            <p class="numeric mt-5 text-sm font-medium text-muted">
                {{ $daftarSesi->count() }} sesi terjadwal hari ini
            </p>

            <div class="mt-3 space-y-5">
                @foreach ($daftarSesi as $sesi)
                    <article data-sesi-id="{{ $sesi->id_sesi }}" class="rounded-[16px] border border-line bg-white p-5 shadow-card sm:p-7">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-tint px-2.5 py-0.5 text-xs font-semibold text-primary-deep">
                                        {{ $sesi->fase }} · Minggu {{ $sesi->minggu_ke }}
                                    </span>
                                    <span class="numeric text-xs font-medium text-muted">
                                        {{ $sesi->tanggal_sesi->translatedFormat('l, d F Y') }}
                                    </span>
                                </div>
                                <h2 class="mt-2 text-lg font-bold text-ink sm:text-xl">{{ $sesi->tujuan_sesi }}</h2>
                            </div>

                            <x-button href="{{ route('today.show', $sesi->id_sesi) }}" variant="secondary" size="sm">
                                Lihat Detail Sesi
                            </x-button>
                        </div>

                        <x-today-session-details :sesi="$sesi" />

                        <div class="mt-5 flex flex-wrap gap-3 border-t border-line pt-4">
                            <x-button href="{{ route('log.index', ['sesi' => $sesi->id_sesi]) }}" variant="primary" size="sm">
                                Catat Aktivitas
                            </x-button>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </main>
</x-layouts.app>
