@php
    $badgeStatus = [
        'terencana' => 'bg-tint text-primary-deep',
        'selesai' => 'bg-lime/25 text-on-lime-strong',
        'terlewat' => 'bg-danger/10 text-danger',
        'diubah' => 'bg-primary-100 text-primary-deep',
    ];
@endphp

<x-layouts.app title="Perjalanan Latihan — Veloa" description="Lihat rencana latihan per fase dan minggu, ringkasan beban mingguan, kalender latihan, dan ubah jadwal sesi.">
    <x-app-nav active="journey.*" />

    <main class="mx-auto max-w-5xl px-5 py-8 sm:px-6 sm:py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="label-caps text-primary">Veloa Journey</p>
                <h1 class="mt-2 text-2xl font-bold text-ink sm:text-3xl">Perjalanan Latihan</h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-body">
                    Pantau rencana latihan berdasarkan fase dan minggu, lihat ringkasan beban mingguan,
                    serta kelola jadwal sesi melalui kalender latihan.
                </p>
            </div>

            @if ($rencanaLatihan !== null)
                <div class="flex flex-wrap gap-2">
                    <x-button href="{{ route('journey.index') }}" variant="{{ empty($modeKalender) ? 'primary' : 'secondary' }}" size="sm">
                        Rencana Latihan
                    </x-button>
                    <x-button href="{{ route('journey.calendar', $rencanaLatihan->id_rencana) }}" variant="{{ ! empty($modeKalender) ? 'primary' : 'secondary' }}" size="sm">
                        Buka Kalender
                    </x-button>
                </div>
            @endif
        </div>

        @if (! empty($pesanStatus))
            <div class="mt-6">
                <x-alert-status :status="$pesanStatus" />
            </div>
        @endif

        <div
            data-cancel-banner
            @class(['mt-6 rounded-[12px] border border-line bg-tint px-4 py-3 text-sm text-primary-deep', 'hidden' => empty($pesanBatal)])
            role="status"
        >
            {{ $pesanBatal ?? 'Perubahan jadwal dibatalkan. Jadwal sebelumnya tetap dipertahankan.' }}
        </div>

        @if (! empty($pesanGagalSimpan))
            <div class="mt-6 rounded-[12px] border border-danger/25 bg-danger/5 px-4 py-3 text-sm text-danger" role="alert">
                {{ $pesanGagalSimpan }}
            </div>
        @endif

        @if ($rencanaLatihan === null)
            {{-- ============ RENCANA BELUM TERSEDIA ============ --}}
            <section class="mt-6 rounded-[16px] border border-line bg-white p-6 shadow-card sm:p-8">
                <h2 class="text-lg font-bold text-ink">Rencana latihan belum tersedia</h2>
                <p class="mt-2 text-sm leading-relaxed text-body">
                    {{ $pesanKosong ?? 'Target atau data rencana latihan perlu dilengkapi sebelum perjalanan latihan dapat ditampilkan.' }}
                </p>

                <div class="mt-5 flex flex-wrap gap-3">
                    <x-button href="{{ route('goal.index') }}" variant="primary" size="sm">Ke Target Saya</x-button>
                    <x-button href="{{ route('gap.index') }}" variant="secondary" size="sm">Ke Jarak ke Target</x-button>
                </div>
            </section>
        @else
            <div class="mt-6 space-y-6">
                {{-- ============ DETAIL SESI & PERUBAHAN JADWAL ============ --}}
                @if ($sesiTerpilih !== null)
                    <section data-schedule-panel class="rounded-[16px] border border-primary/30 bg-white p-5 shadow-card sm:p-7">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
                            <div>
                                <p class="label-caps text-primary">Detail Sesi &amp; Ubah Jadwal</p>
                                <h2 class="mt-1 text-lg font-bold text-ink">{{ $sesiTerpilih->tujuan_sesi }}</h2>
                            </div>
                            <a href="{{ route('journey.calendar', ['id_rencana' => $rencanaLatihan->id_rencana, 'batal' => 1]) }}"
                               data-cancel-url="{{ route('journey.calendar', $rencanaLatihan->id_rencana) }}"
                               onclick="return batalkanPerubahan(event, this)"
                               class="text-sm font-medium text-muted hover:text-primary">
                                Batalkan perubahan
                            </a>
                        </div>

                        <dl class="mt-4 grid gap-4 rounded-[12px] border border-line bg-surface p-4 text-sm sm:grid-cols-4">
                            <div>
                                <dt class="text-xs font-semibold uppercase text-muted">Fase / Minggu</dt>
                                <dd class="mt-1 font-semibold text-ink">{{ $sesiTerpilih->fase }} · Minggu {{ $sesiTerpilih->minggu_ke }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase text-muted">Jadwal Saat Ini</dt>
                                <dd class="mt-1 font-semibold text-ink">
                                    {{ $sesiTerpilih->tanggal_sesi->translatedFormat('d F Y') }}
                                    · {{ $sesiTerpilih->waktu_sesi ? substr((string) $sesiTerpilih->waktu_sesi, 0, 5) : 'Waktu belum ditentukan' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase text-muted">Durasi &amp; Intensitas</dt>
                                <dd class="mt-1 font-semibold text-ink">{{ $sesiTerpilih->durasi_menit }} menit · {{ $sesiTerpilih->intensitas }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase text-muted">Status</dt>
                                <dd class="mt-1">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeStatus[$sesiTerpilih->status_sesi] ?? 'bg-tint text-ink' }}">
                                        {{ ucfirst($sesiTerpilih->status_sesi) }}
                                    </span>
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-4 space-y-1.5 rounded-[12px] border border-line bg-surface/60 p-4 text-xs leading-relaxed text-body">
                            @if ($sesiTerpilih->instruksi_pemanasan)
                                <p><strong class="text-ink">Pemanasan:</strong> {{ $sesiTerpilih->instruksi_pemanasan }}</p>
                            @endif
                            <p><strong class="text-ink">Latihan Inti:</strong> {{ $sesiTerpilih->instruksi_latihan_inti }}</p>
                            @if ($sesiTerpilih->instruksi_pendinginan)
                                <p><strong class="text-ink">Pendinginan:</strong> {{ $sesiTerpilih->instruksi_pendinginan }}</p>
                            @endif
                            @if ($sesiTerpilih->tips_latihan)
                                <p><strong class="text-ink">Tips Latihan:</strong> {{ $sesiTerpilih->tips_latihan }}</p>
                            @endif
                        </div>

                        @if (! empty($pesanKesalahanJadwal))
                            <div class="mt-4 rounded-[12px] border border-danger/25 bg-danger/5 px-4 py-3 text-sm text-danger" role="alert">
                                <p class="font-semibold">Periksa kembali tanggal dan waktu baru:</p>
                                <ul class="mt-1 list-disc pl-5">
                                    @foreach ($pesanKesalahanJadwal as $msgs)
                                        @foreach ((array) $msgs as $msg)
                                            <li>{{ $msg }}</li>
                                        @endforeach
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if (! empty($menungguKonfirmasi))
                            {{-- Langkah konfirmasi setelah validasi berhasil --}}
                            <div class="mt-5 rounded-[12px] border border-primary/25 bg-tint/50 p-4">
                                <p class="text-sm font-semibold text-ink">Konfirmasi Perubahan Jadwal</p>
                                <p class="mt-1 text-sm text-body">
                                    Jadwal valid. Sesi akan dipindahkan ke
                                    <strong class="text-ink">{{ \Carbon\Carbon::parse($tanggalBaru)->translatedFormat('d F Y') }}</strong>
                                    @if ($waktuBaru !== null && $waktuBaru !== '')
                                        pukul <strong class="text-ink">{{ $waktuBaru }}</strong>.
                                    @else
                                        (waktu belum ditentukan).
                                    @endif
                                </p>

                                <div class="mt-4 flex flex-wrap gap-3">
                                    <form method="POST" action="{{ route('journey.confirm', ['id_rencana' => $rencanaLatihan->id_rencana, 'id_sesi' => $sesiTerpilih->id_sesi]) }}">
                                        @csrf
                                        <input type="hidden" name="tanggal_baru" value="{{ $tanggalBaru }}">
                                        <input type="hidden" name="waktu_baru" value="{{ $waktuBaru }}">
                                        <x-button type="submit" variant="primary" size="sm">Konfirmasi Perubahan</x-button>
                                    </form>
                                    <x-button
                                        href="{{ route('journey.calendar', ['id_rencana' => $rencanaLatihan->id_rencana, 'batal' => 1]) }}"
                                        data-cancel-url="{{ route('journey.calendar', $rencanaLatihan->id_rencana) }}"
                                        onclick="return batalkanPerubahan(event, this)"
                                        variant="secondary"
                                        size="sm"
                                    >
                                        Batalkan Perubahan
                                    </x-button>
                                </div>
                            </div>
                        @else
                            {{-- Formulir periksa jadwal baru --}}
                            <form data-schedule-form method="POST" action="{{ route('journey.check', ['id_rencana' => $rencanaLatihan->id_rencana, 'id_sesi' => $sesiTerpilih->id_sesi]) }}" class="mt-5 grid gap-4 sm:grid-cols-2" novalidate>
                                @csrf
                                <div>
                                    <x-input-label for="tanggal_baru" value="Tanggal sesi baru" required />
                                    <x-text-input id="tanggal_baru" name="tanggal_baru" type="date" class="mt-1.5" :value="$tanggalBaru" required />
                                </div>
                                <div>
                                    <x-input-label for="waktu_baru" value="Waktu sesi baru (opsional)" />
                                    <x-text-input id="waktu_baru" name="waktu_baru" type="time" class="mt-1.5" :value="$waktuBaru" />
                                </div>
                                <div class="flex flex-wrap gap-3 sm:col-span-2">
                                    <x-button type="submit" variant="primary" size="sm">Periksa Jadwal</x-button>
                                    <x-button
                                        href="{{ route('journey.calendar', ['id_rencana' => $rencanaLatihan->id_rencana, 'batal' => 1]) }}"
                                        data-cancel-url="{{ route('journey.calendar', $rencanaLatihan->id_rencana) }}"
                                        onclick="return batalkanPerubahan(event, this)"
                                        variant="secondary"
                                        size="sm"
                                    >
                                        Batal
                                    </x-button>
                                </div>
                            </form>
                        @endif
                    </section>
                @endif

                {{-- ============ RINGKASAN RENCANA, GARIS WAKTU FASE & FILTER ============ --}}
                <section class="rounded-[16px] border border-line bg-white p-5 shadow-card sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line pb-4">
                        <div>
                            <p class="label-caps text-primary">Rencana Aktif</p>
                            <h2 class="mt-1 text-lg font-bold text-ink">
                                {{ $rencanaLatihan->tanggal_mulai->translatedFormat('d M Y') }} – {{ $rencanaLatihan->tanggal_selesai->translatedFormat('d M Y') }}
                            </h2>
                        </div>

                        <form method="GET" action="{{ route('journey.filter', $rencanaLatihan->id_rencana) }}" class="flex flex-wrap items-end gap-2">
                            <div>
                                <label for="fase" class="block text-xs font-semibold text-muted">Fase</label>
                                <select id="fase" name="fase" class="mt-1 rounded-[10px] border border-line bg-white px-3 py-2 text-sm text-ink">
                                    <option value="">Semua fase</option>
                                    @foreach ($daftarFase as $f)
                                        <option value="{{ $f }}" @selected($faseTerpilih === $f)>{{ $f }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="minggu_ke" class="block text-xs font-semibold text-muted">Minggu</label>
                                <select id="minggu_ke" name="minggu_ke" class="mt-1 rounded-[10px] border border-line bg-white px-3 py-2 text-sm text-ink">
                                    <option value="">Semua minggu</option>
                                    @foreach ($daftarMinggu as $m)
                                        <option value="{{ $m }}" @selected((string) $mingguTerpilih === (string) $m)>Minggu {{ $m }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <x-button type="submit" variant="secondary" size="sm">Tampilkan</x-button>
                        </form>
                    </div>

                    {{-- Garis Waktu Fase Latihan --}}
                    @if (! empty($garisWaktuFase) && $garisWaktuFase->isNotEmpty())
                        <div class="mt-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-muted">Garis Waktu Fase Latihan</p>
                            <div class="mt-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                @foreach ($garisWaktuFase as $tahap)
                                    <div class="rounded-[12px] border px-3.5 py-3 {{ $faseTerpilih === $tahap['fase'] ? 'border-primary bg-tint/70' : 'border-line bg-surface' }}">
                                        <p class="text-sm font-bold text-ink">{{ $tahap['fase'] }}</p>
                                        <p class="numeric mt-0.5 text-xs text-body">
                                            @if ($tahap['minggu_awal'] === $tahap['minggu_akhir'])
                                                Minggu {{ $tahap['minggu_awal'] }}
                                            @else
                                                Minggu {{ $tahap['minggu_awal'] }}–{{ $tahap['minggu_akhir'] }}
                                            @endif
                                            · {{ $tahap['jumlah_sesi'] }} sesi · {{ $tahap['total_durasi'] }} menit
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Ringkasan Beban Latihan Mingguan --}}
                    <div class="mt-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs font-semibold uppercase tracking-wide text-muted">
                                Ringkasan Beban Latihan Mingguan
                                ({{ $mingguTerpilih ? 'Minggu '.$mingguTerpilih : 'Seluruh Minggu' }})
                            </p>
                        </div>

                        <div class="mt-2 grid gap-4 sm:grid-cols-3">
                            <div class="rounded-[12px] border border-line bg-surface p-4">
                                <p class="text-xs font-semibold uppercase text-muted">Jumlah Sesi</p>
                                <p class="numeric mt-1 text-2xl font-bold text-ink">{{ $ringkasanBebanMingguan['jumlah_sesi'] ?? 0 }}</p>
                            </div>
                            <div class="rounded-[12px] border border-line bg-surface p-4">
                                <p class="text-xs font-semibold uppercase text-muted">Total Durasi</p>
                                <p class="numeric mt-1 text-2xl font-bold text-primary-deep">{{ $ringkasanBebanMingguan['total_durasi_menit'] ?? 0 }} <span class="text-sm font-semibold">menit</span></p>
                            </div>
                            <div class="rounded-[12px] border border-line bg-surface p-4">
                                <p class="text-xs font-semibold uppercase text-muted">Sebaran Intensitas</p>
                                @if (! empty($ringkasanBebanMingguan['sebaran_intensitas']))
                                    <p class="mt-1 text-sm font-medium text-ink">
                                        @foreach ($ringkasanBebanMingguan['sebaran_intensitas'] as $intensitas => $jumlah)
                                            <span class="mr-2 inline-block">{{ $intensitas }}: {{ $jumlah }}</span>
                                        @endforeach
                                    </p>
                                @else
                                    <p class="mt-1 text-sm text-muted">Ringkasan belum tersedia.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ============ DAFTAR SESI & KALENDER LATIHAN ============ --}}
                <section class="overflow-hidden rounded-[16px] border border-line bg-white shadow-card">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4 sm:px-6">
                        <h2 data-list-heading class="text-base font-bold text-ink">
                            {{ ! empty($modeKalender) ? 'Kalender Latihan' : 'Daftar Sesi Latihan' }}
                        </h2>
                        <span class="numeric text-xs font-medium text-muted">
                            {{ $daftarSesi->count() }} sesi ditampilkan
                        </span>
                    </div>

                    @if ($daftarSesi->isEmpty())
                        <p class="px-5 py-8 text-center text-sm text-muted">Belum ada sesi latihan pada pilihan fase atau minggu ini.</p>
                    @elseif (! empty($modeKalender))
                        {{-- Tampilan Kalender dikelompokkan per tanggal --}}
                        @php
                            $sesiPerTanggal = $daftarSesi->groupBy(fn ($item) => $item->tanggal_sesi->format('Y-m-d'));
                        @endphp
                        <div class="divide-y divide-line">
                            @foreach ($sesiPerTanggal as $tanggalKey => $kelompok)
                                @php $tanggalObj = $kelompok->first()->tanggal_sesi; @endphp
                                <div class="grid gap-4 px-5 py-5 sm:grid-cols-[190px_1fr] sm:px-6">
                                    <div class="sm:border-r sm:border-line sm:pr-4">
                                        <p class="label-caps text-primary">{{ $tanggalObj->translatedFormat('l') }}</p>
                                        <p class="numeric mt-1 text-base font-bold text-ink">{{ $tanggalObj->translatedFormat('d F Y') }}</p>
                                    </div>

                                    <div class="space-y-3">
                                        @foreach ($kelompok as $sesi)
                                            <article class="flex flex-col justify-between gap-3 rounded-[12px] border border-line bg-surface p-4 sm:flex-row sm:items-center">
                                                <div class="min-w-0 flex-1 space-y-1">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <span class="rounded-full bg-white px-2.5 py-0.5 text-xs font-semibold text-primary-deep">
                                                            {{ $sesi->fase }} · Minggu {{ $sesi->minggu_ke }}
                                                        </span>
                                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeStatus[$sesi->status_sesi] ?? 'bg-tint text-ink' }}">
                                                            {{ ucfirst($sesi->status_sesi) }}
                                                        </span>
                                                    </div>

                                                    <h3 class="text-sm font-bold text-ink sm:text-base">{{ $sesi->tujuan_sesi }}</h3>

                                                    <p class="numeric text-xs text-body sm:text-sm">
                                                        {{ $sesi->waktu_sesi ? substr((string) $sesi->waktu_sesi, 0, 5) : 'Waktu belum ditentukan' }}
                                                        · {{ $sesi->durasi_menit }} menit · {{ $sesi->intensitas }}
                                                    </p>
                                                </div>

                                                <div class="shrink-0">
                                                    <x-button href="{{ route('journey.edit', $sesi->id_sesi) }}" variant="secondary" size="sm">
                                                        Ubah Jadwal
                                                    </x-button>
                                                </div>
                                            </article>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="divide-y divide-line">
                            @foreach ($daftarSesi as $sesi)
                                <article class="flex flex-col gap-4 px-5 py-5 sm:flex-row sm:items-start sm:justify-between sm:px-6">
                                    <div class="min-w-0 flex-1 space-y-1.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-full bg-tint px-2.5 py-0.5 text-xs font-semibold text-primary-deep">
                                                {{ $sesi->fase }} · Minggu {{ $sesi->minggu_ke }}
                                            </span>
                                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeStatus[$sesi->status_sesi] ?? 'bg-tint text-ink' }}">
                                                {{ ucfirst($sesi->status_sesi) }}
                                            </span>
                                        </div>

                                        <h3 class="text-base font-bold text-ink">{{ $sesi->tujuan_sesi }}</h3>

                                        <p class="numeric text-sm text-body">
                                            {{ $sesi->tanggal_sesi->translatedFormat('l, d F Y') }}
                                            · {{ $sesi->waktu_sesi ? substr((string) $sesi->waktu_sesi, 0, 5) : 'Waktu belum ditentukan' }}
                                            · {{ $sesi->durasi_menit }} menit · {{ $sesi->intensitas }}
                                        </p>

                                        <p class="text-xs leading-relaxed text-muted">
                                            <strong class="text-ink">Inti:</strong> {{ $sesi->instruksi_latihan_inti }}
                                            @if ($sesi->instruksi_pemanasan)
                                                · <strong class="text-ink">Pemanasan:</strong> {{ $sesi->instruksi_pemanasan }}
                                            @endif
                                            @if ($sesi->instruksi_pendinginan)
                                                · <strong class="text-ink">Pendinginan:</strong> {{ $sesi->instruksi_pendinginan }}
                                            @endif
                                            @if ($sesi->tips_latihan)
                                                · <strong class="text-ink">Tips:</strong> {{ $sesi->tips_latihan }}
                                            @endif
                                        </p>
                                    </div>

                                    <div class="shrink-0">
                                        <x-button href="{{ route('journey.edit', $sesi->id_sesi) }}" variant="secondary" size="sm">
                                            Ubah Jadwal
                                        </x-button>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>
        @endif
    </main>

    <script>
        /**
         * Membatalkan perubahan jadwal di sisi tampilan FormJourney
         * tanpa mengirim permintaan penyimpanan ke JourneyController.
         */
        function batalkanPerubahan(event, element) {
            if (event) {
                event.preventDefault();
            }

            const panel = document.querySelector('[data-schedule-panel]');
            if (panel) {
                const form = panel.querySelector('[data-schedule-form]');
                if (form) {
                    form.reset();
                }
                panel.remove();
            }

            const banner = document.querySelector('[data-cancel-banner]');
            if (banner) {
                banner.textContent = 'Perubahan jadwal dibatalkan. Jadwal sebelumnya tetap dipertahankan.';
                banner.classList.remove('hidden');
            }

            const heading = document.querySelector('[data-list-heading]');
            if (heading) {
                heading.textContent = 'Kalender Latihan';
            }

            const cleanUrl = element && element.dataset ? element.dataset.cancelUrl : null;
            if (cleanUrl && window.history && window.history.replaceState) {
                window.history.replaceState({}, '', cleanUrl);
            }

            return false;
        }
    </script>
</x-layouts.app>
