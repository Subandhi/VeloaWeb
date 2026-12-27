@php
    $modeForm = old('form_mode');
    $isManual = $modeForm === 'manual';
    $isRecord = $modeForm === 'record';

    $labelStatus = [
        'terencana' => 'Terencana',
        'selesai' => 'Selesai',
        'terlewat' => 'Terlewat',
        'diubah' => 'Diubah',
    ];

    $badgeStatus = [
        'terencana' => 'bg-tint text-primary-deep',
        'selesai' => 'bg-lime/25 text-on-lime-strong',
        'terlewat' => 'bg-danger/10 text-danger',
        'diubah' => 'bg-primary-100 text-primary-deep',
    ];

    $labelMetode = [
        'manual' => 'Manual',
        'record' => 'Record',
    ];

    $labelRpe = [
        0 => 'Istirahat',
        1 => 'Sangat ringan',
        2 => 'Ringan',
        3 => 'Ringan-sedang',
        4 => 'Sedang',
        5 => 'Agak berat',
        6 => 'Agak berat',
        7 => 'Berat',
        8 => 'Sangat berat',
        9 => 'Sangat berat sekali',
        10 => 'Maksimal',
    ];

    $fieldClass = fn (bool $invalid): string => 'mt-1.5 block w-full rounded-[12px] border bg-white px-4 py-3 text-base text-ink shadow-xs transition '
        .'placeholder:text-muted/70 focus-visible:outline-none focus-visible:ring-4 sm:py-2.5 sm:text-sm '
        .($invalid
            ? 'border-danger focus-visible:ring-danger/40'
            : 'border-line focus-visible:border-primary focus-visible:ring-primary/25');

    $nilaiManual = function (string $key, mixed $default = '') use ($isManual): string {
        $nilai = $isManual ? old($key, $default) : $default;

        return is_scalar($nilai) ? (string) $nilai : '';
    };

    $nilaiRecord = function (string $key, mixed $default = '') use ($isRecord): string {
        $nilai = $isRecord ? old($key, $default) : $default;

        return is_scalar($nilai) ? (string) $nilai : '';
    };

    $formatTanggalInput = function (string $nilai): string {
        $normal = str_replace('T', ' ', trim($nilai));

        if ($normal === '') {
            return '';
        }

        return str_replace(' ', 'T', substr($normal, 0, 16));
    };

    $manualInvalid = fn (string $field): bool => $isManual && $errors->has($field);
    $recordInvalid = fn (string $field): bool => $isRecord && $errors->has($field);
    $manualMessages = fn (string $field): array => $isManual ? $errors->get($field) : [];
    $recordMessages = fn (string $field): array => $isRecord ? $errors->get($field) : [];

    $manualTanggal = $formatTanggalInput($nilaiManual('tanggal_aktivitas', now()->format('Y-m-d\TH:i')));
    $recordTanggal = $formatTanggalInput($nilaiRecord('tanggal_aktivitas', ''));

    $sesiDefault = $sesiTerkait !== null && ! in_array($sesiTerkait->id_sesi, $idSesiDenganCatatan, true)
        ? $sesiTerkait->id_sesi
        : null;
    $sesiManual = $nilaiManual('sesi_id', $sesiDefault);
    $sesiRecord = $nilaiRecord('sesi_id', $sesiDefault);

    $catatanSesiTerkait = $sesiTerkait !== null
        ? $catatanAktivitas->firstWhere('sesi_id', $sesiTerkait->id_sesi)
        : null;
@endphp

<x-layouts.app title="Catat Aktivitas — Veloa" description="Catat aktivitas lari secara manual atau melalui Record, kelola riwayat, dan tandai status sesi latihan.">
    <x-app-nav active="log.*" />

    <main class="mx-auto max-w-5xl px-5 py-8 sm:px-6 sm:py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="label-caps text-primary">Veloa Log</p>
                <h1 class="mt-2 text-2xl font-bold text-ink sm:text-3xl">Catat Aktivitas</h1>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-body">
                    Catat lari secara manual atau melalui Record GPS browser, periksa riwayat aktivitas,
                    ubah atau hapus catatanmu, dan tandai status sesi latihan.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('today.index') }}" variant="secondary" size="sm">
                    Latihan Hari Ini
                </x-button>
                <x-button href="{{ route('journey.index') }}" variant="secondary" size="sm">
                    Perjalanan Latihan
                </x-button>
            </div>
        </div>

        @if (session('status'))
            <div class="mt-6">
                <x-alert-status :status="session('status')" />
            </div>
        @endif

        @if ($errors->any())
            <div class="mt-4 rounded-[12px] border border-danger/25 bg-danger/5 px-4 py-3 text-sm text-danger" role="alert">
                <p class="font-semibold">Data aktivitas belum dapat diproses.</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 text-danger/90">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($pesanSesi)
            <div class="mt-4 rounded-[12px] border border-line bg-tint/60 px-4 py-3 text-sm text-body" role="status" data-log-session-notice>
                {{ $pesanSesi }}
            </div>
        @endif

        @if ($sesiTerkait !== null)
            <section class="mt-6 rounded-[16px] border border-primary/30 bg-white p-5 shadow-card sm:p-6" data-log-session="{{ $sesiTerkait->id_sesi }}">
                <p class="label-caps text-primary">Sesi terkait</p>
                <div class="mt-1 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-ink">{{ $sesiTerkait->tujuan_sesi }}</h2>
                        <p class="numeric mt-2 text-sm text-body">
                            {{ $sesiTerkait->tanggal_sesi->translatedFormat('l, d F Y') }}
                            · {{ filled($sesiTerkait->waktu_sesi) ? substr((string) $sesiTerkait->waktu_sesi, 0, 5) : 'Waktu belum ditentukan' }}
                            · {{ $sesiTerkait->durasi_menit }} menit
                            · {{ $sesiTerkait->intensitas }}
                        </p>
                    </div>

                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeStatus[$sesiTerkait->status_sesi] ?? 'bg-tint text-ink' }}">
                        {{ $labelStatus[$sesiTerkait->status_sesi] ?? ucfirst($sesiTerkait->status_sesi) }}
                    </span>
                </div>

                @if ($catatanSesiTerkait !== null)
                    <p class="mt-3 rounded-[12px] border border-line bg-surface px-3 py-2 text-xs leading-relaxed text-body">
                        Sesi ini sudah memiliki catatan aktivitas.
                        <a href="{{ route('log.edit', ['id_aktivitas' => $catatanSesiTerkait->id_aktivitas]) }}" class="font-semibold text-primary hover:text-primary-deep">
                            Ubah catatan terkait
                        </a>
                        atau pilih sesi lain pada formulir.
                    </p>
                @else
                    <p class="mt-3 text-xs leading-relaxed text-muted">
                        Sesi ini sudah dipilih pada formulir di bawah. Satu sesi hanya dapat memiliki satu catatan aktivitas.
                    </p>
                @endif
            </section>
        @endif

        <div class="mt-6 space-y-6">
            <section id="catat-manual" class="rounded-[16px] border border-line bg-white p-5 shadow-card sm:p-7" data-manual-activity>
                <div class="border-b border-line pb-4">
                    <p class="label-caps text-primary">Pencatatan manual</p>
                    <h2 class="mt-1 text-lg font-bold text-ink">Catat Manual</h2>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-body">
                        Isi tanggal dan waktu, jarak, durasi, serta RPE. Durasi ditulis dalam menit dan detik,
                        lalu disimpan oleh sistem sebagai total detik.
                    </p>
                </div>

                <form method="POST" action="{{ route('log.store') }}" class="mt-5 space-y-5" novalidate data-activity-form="manual">
                    @csrf
                    <input type="hidden" name="form_mode" value="manual">
                    <input type="hidden" name="metode_pencatatan" value="manual">

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <x-input-label for="manual-tanggal_aktivitas" value="Tanggal dan waktu aktivitas" required />
                            <x-text-input
                                id="manual-tanggal_aktivitas"
                                name="tanggal_aktivitas"
                                type="datetime-local"
                                class="mt-1.5"
                                :value="$manualTanggal"
                                required
                                :invalid="$manualInvalid('tanggal_aktivitas')"
                                aria-describedby="manual-tanggal-error"
                            />
                            <x-input-error id="manual-tanggal-error" :messages="$manualMessages('tanggal_aktivitas')" class="mt-1.5" />
                        </div>

                        <div>
                            <x-input-label for="manual-sesi_id" value="Sesi latihan (opsional)" />
                            <select
                                id="manual-sesi_id"
                                name="sesi_id"
                                aria-describedby="manual-sesi-hint manual-sesi-error"
                                aria-invalid="{{ $manualInvalid('sesi_id') ? 'true' : 'false' }}"
                                class="{{ $fieldClass($manualInvalid('sesi_id')) }}"
                            >
                                <option value="" @selected($sesiManual === '')>Tanpa sesi (aktivitas mandiri)</option>
                                @foreach ($daftarSesi as $sesiPilihan)
                                    <option value="{{ $sesiPilihan->id_sesi }}" @selected($sesiManual === (string) $sesiPilihan->id_sesi)>
                                        {{ $sesiPilihan->tanggal_sesi->translatedFormat('d M Y') }}
                                        · {{ $sesiPilihan->waktu_sesi ? substr((string) $sesiPilihan->waktu_sesi, 0, 5) : 'Tanpa waktu' }}
                                        · {{ $sesiPilihan->tujuan_sesi }}
                                        @if (in_array($sesiPilihan->id_sesi, $idSesiDenganCatatan, true))
                                            · sudah dicatat
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            <p id="manual-sesi-hint" class="mt-1.5 text-xs text-muted">
                                Hanya sesi milikmu yang ditampilkan. Biarkan kosong untuk aktivitas mandiri.
                            </p>
                            <x-input-error id="manual-sesi-error" :messages="$manualMessages('sesi_id')" class="mt-1.5" />
                        </div>

                        <div>
                            <x-input-label for="manual-jarak_km" value="Jarak (km)" required />
                            <x-text-input
                                id="manual-jarak_km"
                                name="jarak_km"
                                type="number"
                                class="mt-1.5 numeric"
                                :value="$nilaiManual('jarak_km')"
                                step="0.01"
                                min="0.01"
                                max="99999.99"
                                inputmode="decimal"
                                placeholder="Contoh: 5.00"
                                required
                                :invalid="$manualInvalid('jarak_km')"
                                aria-describedby="manual-jarak-hint manual-jarak-error"
                            />
                            <p id="manual-jarak-hint" class="mt-1.5 text-xs text-muted">Nilai positif, maksimal 2 angka desimal.</p>
                            <x-input-error id="manual-jarak-error" :messages="$manualMessages('jarak_km')" class="mt-1.5" />
                        </div>

                        <div>
                            <x-input-label for="manual-rpe" value="RPE (skala CR-10, 0–10)" required />
                            <select
                                id="manual-rpe"
                                name="rpe"
                                required
                                aria-describedby="manual-rpe-hint manual-rpe-error"
                                aria-invalid="{{ $manualInvalid('rpe') ? 'true' : 'false' }}"
                                class="{{ $fieldClass($manualInvalid('rpe')) }}"
                            >
                                <option value="" disabled @selected($nilaiManual('rpe') === '')>Pilih RPE</option>
                                @for ($rpe = 0; $rpe <= 10; $rpe++)
                                    <option value="{{ $rpe }}" @selected($nilaiManual('rpe') === (string) $rpe)>
                                        {{ $rpe }} — {{ $labelRpe[$rpe] }}
                                    </option>
                                @endfor
                            </select>
                            <p id="manual-rpe-hint" class="mt-1.5 text-xs text-muted">0 = istirahat, 10 = usaha maksimal. Gunakan skala CR-10 secara konsisten.</p>
                            <x-input-error id="manual-rpe-error" :messages="$manualMessages('rpe')" class="mt-1.5" />
                        </div>

                        <div>
                            <x-input-label for="manual-durasi_menit" value="Durasi — menit" required />
                            <x-text-input
                                id="manual-durasi_menit"
                                name="durasi_menit"
                                type="number"
                                class="mt-1.5 numeric"
                                :value="$nilaiManual('durasi_menit')"
                                step="1"
                                min="0"
                                max="71582788"
                                inputmode="numeric"
                                placeholder="Contoh: 30"
                                required
                                :invalid="$manualInvalid('durasi_menit')"
                                aria-describedby="manual-durasi-hint manual-durasi-error"
                            />
                            <x-input-error id="manual-durasi-error" :messages="$manualMessages('durasi_menit')" class="mt-1.5" />
                        </div>

                        <div>
                            <x-input-label for="manual-durasi_detik_tambahan" value="Durasi — detik tambahan (0–59)" />
                            <x-text-input
                                id="manual-durasi_detik_tambahan"
                                name="durasi_detik_tambahan"
                                type="number"
                                class="mt-1.5 numeric"
                                :value="$nilaiManual('durasi_detik_tambahan', '0')"
                                step="1"
                                min="0"
                                max="59"
                                inputmode="numeric"
                                placeholder="0"
                                :invalid="$manualInvalid('durasi_detik_tambahan')"
                                aria-describedby="manual-durasi-hint manual-detik-error"
                            />
                            <x-input-error id="manual-detik-error" :messages="$manualMessages('durasi_detik_tambahan')" class="mt-1.5" />
                        </div>
                    </div>

                    <p id="manual-durasi-hint" class="text-xs leading-relaxed text-muted">
                        Total durasi harus lebih besar dari 0 detik dan disimpan dalam detik.
                        Contoh: 30 menit 15 detik disimpan sebagai 1.815 detik.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 border-t border-line pt-5">
                        <x-button type="submit" variant="primary">Simpan Aktivitas Manual</x-button>
                        <x-button type="reset" variant="secondary">Bersihkan Formulir</x-button>
                    </div>
                </form>
            </section>

            <section id="rekam-record" class="rounded-[16px] border border-line bg-white p-5 shadow-card sm:p-7" data-record-activity>
                <div class="border-b border-line pb-4">
                    <p class="label-caps text-primary">Perekaman browser</p>
                    <h2 class="mt-1 text-lg font-bold text-ink">Rekam dengan Record</h2>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-body">
                        Mulai Record saat siap berlari dan hentikan setelah selesai. Jarak dihitung dari perubahan
                        posisi GPS yang valid di browser; koordinat posisi tidak dikirim atau disimpan ke database.
                    </p>
                </div>

                <div
                    class="mt-5"
                    data-record-root
                    data-record-timezone="{{ config('app.timezone') }}"
                >
                    <div class="rounded-[12px] border border-line bg-surface p-4">
                        <dl class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Status Record</dt>
                                <dd class="mt-1 font-semibold text-ink" data-record-status aria-live="polite">Belum dimulai</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Durasi berjalan</dt>
                                <dd class="numeric mt-1 font-semibold text-ink" data-record-timer>00:00:00</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Jarak sementara</dt>
                                <dd class="numeric mt-1 font-semibold text-ink"><span data-record-distance>0,00</span> km</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Akurasi posisi (perkiraan browser)</dt>
                                <dd class="mt-1 font-semibold text-ink" data-record-accuracy>Belum tersedia</dd>
                            </div>
                        </dl>

                        <p class="mt-3 text-xs leading-relaxed text-muted">
                            Pilih Mulai Record untuk meminta izin lokasi. Perekaman berhenti saat kamu menekan
                            Hentikan Record atau membatalkan. Hasil hanya disimpan setelah kamu menekan tombol simpan.
                            Akurasi posisi hanyalah perkiraan browser dan dapat berbeda tergantung perangkat serta sinyal;
                            jangan jadikan angka ini sebagai jaminan ketepatan jarak.
                        </p>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <x-button type="button" variant="primary" data-record-start>Mulai Record</x-button>
                        <x-button type="button" variant="danger" data-record-stop disabled>Hentikan Record</x-button>
                        <x-button type="button" variant="secondary" data-record-reset hidden>Batalkan Rekaman</x-button>
                    </div>

                    <div class="mt-4 rounded-[12px] border border-danger/25 bg-danger/5 p-4 text-sm text-danger" data-record-message role="alert" hidden></div>
                    <p class="mt-3 text-xs leading-relaxed text-muted" data-record-note hidden></p>

                    <div class="mt-4 rounded-[12px] border border-danger/25 bg-danger/5 p-4 text-sm text-danger" data-record-fallback hidden>
                        <p data-record-fallback-text></p>
                        <a href="#catat-manual" class="mt-2 inline-flex font-semibold underline underline-offset-2">
                            Gunakan pencatatan manual
                        </a>
                    </div>

                    <noscript>
                        <div class="mt-4 rounded-[12px] border border-danger/25 bg-danger/5 p-4 text-sm text-danger" role="alert">
                            Fitur Record memerlukan JavaScript dan dukungan lokasi browser. Gunakan formulir Catat Manual di atas.
                        </div>
                    </noscript>

                    <form method="POST" action="{{ route('log.store-record') }}" class="mt-5" novalidate data-record-form>
                        @csrf
                        <input type="hidden" name="form_mode" value="record">
                        <input type="hidden" name="metode_pencatatan" value="record">
                        <input type="hidden" name="tanggal_aktivitas" data-record-input-tanggal value="{{ $recordTanggal }}">
                        <input type="hidden" name="durasi_detik" data-record-input-durasi value="{{ $nilaiRecord('durasi_detik', '') }}">

                        <div class="space-y-5 rounded-[12px] border border-line bg-surface/70 p-4 sm:p-5" data-record-preview hidden>
                            <div class="border-b border-line pb-3">
                                <h3 class="text-base font-semibold text-ink">Pratinjau hasil Record</h3>
                                <p class="mt-1 text-xs leading-relaxed text-muted">
                                    Periksa kembali hasil sebelum menyimpan. Lengkapi RPE dan sesi terkait bila diperlukan.
                                </p>
                            </div>

                            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Waktu mulai</dt>
                                    <dd class="numeric mt-1 font-semibold text-ink" data-record-preview-waktu>-</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Durasi hasil Record</dt>
                                    <dd class="mt-1 font-semibold text-ink">
                                        <span data-record-preview-durasi>-</span>
                                        (<span class="numeric" data-record-preview-detik>-</span> detik)
                                    </dd>
                                </div>
                            </dl>

                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <x-input-label for="record-jarak_km" value="Jarak hasil Record (km)" required />
                                    <x-text-input
                                        id="record-jarak_km"
                                        name="jarak_km"
                                        type="number"
                                        class="mt-1.5 numeric"
                                        :value="$nilaiRecord('jarak_km', '')"
                                        step="0.01"
                                        min="0.01"
                                        max="99999.99"
                                        inputmode="decimal"
                                        readonly
                                        required
                                        :invalid="$recordInvalid('jarak_km')"
                                        aria-describedby="record-jarak-hint record-jarak-error"
                                        data-record-input-jarak
                                    />
                                    <p id="record-jarak-hint" class="mt-1.5 text-xs text-muted">Dihitung dari posisi GPS valid dan dibulatkan ke 0,01 km terdekat.</p>
                                    <x-input-error id="record-jarak-error" :messages="$recordMessages('jarak_km')" class="mt-1.5" />
                                </div>

                                <div>
                                    <x-input-label for="record-rpe" value="RPE (skala CR-10, 0–10)" required />
                                    <select
                                        id="record-rpe"
                                        name="rpe"
                                        required
                                        data-record-input-rpe
                                        aria-describedby="record-rpe-hint record-rpe-error"
                                        aria-invalid="{{ $recordInvalid('rpe') ? 'true' : 'false' }}"
                                        class="{{ $fieldClass($recordInvalid('rpe')) }}"
                                    >
                                        <option value="" disabled @selected($nilaiRecord('rpe') === '')>Pilih RPE</option>
                                        @for ($rpe = 0; $rpe <= 10; $rpe++)
                                            <option value="{{ $rpe }}" @selected($nilaiRecord('rpe') === (string) $rpe)>
                                                {{ $rpe }} — {{ $labelRpe[$rpe] }}
                                            </option>
                                        @endfor
                                    </select>
                                    <p id="record-rpe-hint" class="mt-1.5 text-xs text-muted">Wajib dipilih sebelum hasil Record disimpan.</p>
                                    <x-input-error id="record-rpe-error" :messages="$recordMessages('rpe')" class="mt-1.5" />
                                </div>

                                <div class="sm:col-span-2">
                                    <x-input-label for="record-sesi_id" value="Sesi latihan (opsional)" />
                                    <select
                                        id="record-sesi_id"
                                        name="sesi_id"
                                        aria-describedby="record-sesi-hint record-sesi-error"
                                        aria-invalid="{{ $recordInvalid('sesi_id') ? 'true' : 'false' }}"
                                        class="{{ $fieldClass($recordInvalid('sesi_id')) }}"
                                    >
                                        <option value="" @selected($sesiRecord === '')>Tanpa sesi (aktivitas mandiri)</option>
                                        @foreach ($daftarSesi as $sesiPilihan)
                                            <option value="{{ $sesiPilihan->id_sesi }}" @selected($sesiRecord === (string) $sesiPilihan->id_sesi)>
                                                {{ $sesiPilihan->tanggal_sesi->translatedFormat('d M Y') }}
                                                · {{ $sesiPilihan->waktu_sesi ? substr((string) $sesiPilihan->waktu_sesi, 0, 5) : 'Tanpa waktu' }}
                                                · {{ $sesiPilihan->tujuan_sesi }}
                                                @if (in_array($sesiPilihan->id_sesi, $idSesiDenganCatatan, true))
                                                    · sudah dicatat
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    <p id="record-sesi-hint" class="mt-1.5 text-xs text-muted">Hanya sesi milikmu yang ditampilkan.</p>
                                    <x-input-error id="record-sesi-error" :messages="$recordMessages('sesi_id')" class="mt-1.5" />
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 border-t border-line pt-4">
                                <x-button type="submit" variant="primary" data-record-save disabled>
                                    Simpan Hasil Record
                                </x-button>
                                <span class="text-xs leading-relaxed text-muted">
                                    Catatan baru dibuat dengan metode Record. Status sesi tidak diubah otomatis.
                                </span>
                            </div>
                        </div>
                    </form>
                </div>
            </section>

            <section id="riwayat-aktivitas" class="rounded-[16px] border border-line bg-white p-5 shadow-card sm:p-7" aria-labelledby="riwayat-aktivitas-title">
                <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line pb-4">
                    <div>
                        <p class="label-caps text-primary">Veloa Log</p>
                        <h2 id="riwayat-aktivitas-title" class="mt-1 text-lg font-bold text-ink">Riwayat Aktivitas</h2>
                        <p class="mt-1 text-sm text-body">Diurutkan dari waktu aktivitas terbaru.</p>
                    </div>
                    <span class="rounded-full bg-tint px-3 py-1 text-xs font-semibold text-primary-deep">
                        {{ $catatanAktivitas->count() }} catatan
                    </span>
                </div>

                @forelse ($catatanAktivitas as $aktivitas)
                    <article class="mt-4 rounded-[16px] border border-line bg-white p-4 sm:p-5" data-activity-row="{{ $aktivitas->id_aktivitas }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="numeric text-sm font-semibold text-ink">
                                    {{ $aktivitas->tanggal_aktivitas->translatedFormat('l, d F Y, H:i') }}
                                </p>
                                <p class="mt-1 text-xs text-muted">
                                    Metode {{ $labelMetode[$aktivitas->metode_pencatatan] ?? ucfirst($aktivitas->metode_pencatatan) }}
                                    · RPE {{ $aktivitas->rpe }}/10 ({{ \App\Models\CatatanAktivitas::RPE_SKALA }})
                                </p>
                            </div>
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $aktivitas->metode_pencatatan === 'record' ? 'bg-primary-100 text-primary-deep' : 'bg-tint text-ink' }}">
                                {{ $labelMetode[$aktivitas->metode_pencatatan] ?? ucfirst($aktivitas->metode_pencatatan) }}
                            </span>
                        </div>

                        <dl class="mt-4 grid grid-cols-2 gap-4 rounded-[12px] bg-surface p-4 text-sm sm:grid-cols-4">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Jarak</dt>
                                <dd class="numeric mt-1 font-semibold text-ink">{{ number_format((float) $aktivitas->jarak_km, 2, ',', '.') }} km</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Durasi</dt>
                                <dd class="mt-1 font-semibold text-ink" title="{{ $aktivitas->durasi_detik }} detik">
                                    {{ $aktivitas->durasiTerformat() }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">RPE</dt>
                                <dd class="numeric mt-1 font-semibold text-ink">{{ $aktivitas->rpe }}/10</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Sesi</dt>
                                <dd class="mt-1 font-semibold text-ink">
                                    @if ($aktivitas->sesiLatihan !== null)
                                        {{ $aktivitas->sesiLatihan->tujuan_sesi }}
                                    @else
                                        Aktivitas mandiri
                                    @endif
                                </dd>
                            </div>
                        </dl>

                        @if ($aktivitas->sesiLatihan !== null)
                            <p class="mt-3 text-xs text-body" data-activity-session="{{ $aktivitas->sesiLatihan->id_sesi }}">
                                Terhubung ke sesi
                                {{ $aktivitas->sesiLatihan->tanggal_sesi->translatedFormat('d F Y') }}
                                · status
                                <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold {{ $badgeStatus[$aktivitas->sesiLatihan->status_sesi] ?? 'bg-tint text-ink' }}">
                                    {{ $labelStatus[$aktivitas->sesiLatihan->status_sesi] ?? ucfirst($aktivitas->sesiLatihan->status_sesi) }}
                                </span>
                            </p>
                        @endif

                        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-line pt-4">
                            <x-button href="{{ route('log.edit', ['id_aktivitas' => $aktivitas->id_aktivitas]) }}" variant="secondary" size="sm">
                                Ubah
                            </x-button>
                            <form
                                method="POST"
                                action="{{ route('log.destroy', ['id_aktivitas' => $aktivitas->id_aktivitas]) }}"
                                onsubmit="return confirm('Hapus catatan aktivitas ini? Tindakan ini tidak dapat dibatalkan.');"
                            >
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="danger" size="sm">Hapus</x-button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="mt-4 rounded-[12px] border border-dashed border-line bg-surface p-6 text-center" data-log-empty>
                        <p class="text-sm font-semibold text-ink">Belum ada catatan aktivitas.</p>
                        <p class="mt-1 text-sm text-body">Catat aktivitas pertamamu secara manual atau melalui Record di atas.</p>
                    </div>
                @endforelse
            </section>

            <section id="status-sesi" class="rounded-[16px] border border-line bg-white p-5 shadow-card sm:p-7" aria-labelledby="status-sesi-title">
                <div class="border-b border-line pb-4">
                    <p class="label-caps text-primary">Status sesi</p>
                    <h2 id="status-sesi-title" class="mt-1 text-lg font-bold text-ink">Tandai Status Sesi Latihan</h2>
                    <p class="mt-1 text-sm leading-relaxed text-body">
                        Tandai sesi milikmu sebagai terlewat atau diubah. Status selesai tidak diubah otomatis
                        oleh pencatatan aktivitas, dan catatan aktivitas tetap menjadi data terpisah.
                    </p>
                </div>

                @forelse ($daftarSesi as $sesi)
                    <article class="mt-4 rounded-[12px] border border-line bg-surface/70 p-4" data-session-status-row="{{ $sesi->id_sesi }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="text-sm font-semibold text-ink">{{ $sesi->tujuan_sesi }}</h3>
                                <p class="numeric mt-1 text-xs text-body">
                                    {{ $sesi->tanggal_sesi->translatedFormat('d F Y') }}
                                    · {{ filled($sesi->waktu_sesi) ? substr((string) $sesi->waktu_sesi, 0, 5) : 'Waktu belum ditentukan' }}
                                    · {{ $sesi->durasi_menit }} menit
                                    · {{ $sesi->intensitas }}
                                </p>
                            </div>
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeStatus[$sesi->status_sesi] ?? 'bg-tint text-ink' }}">
                                {{ $labelStatus[$sesi->status_sesi] ?? ucfirst($sesi->status_sesi) }}
                            </span>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            @if (in_array($sesi->id_sesi, $idSesiDenganCatatan, true))
                                <span class="mr-auto text-xs text-muted">Sudah memiliki catatan aktivitas</span>
                            @else
                                <a href="{{ route('log.index', ['sesi' => $sesi->id_sesi]) }}#catat-manual" class="mr-auto text-sm font-medium text-primary hover:text-primary-deep">
                                    Pilih untuk dicatat
                                </a>
                            @endif

                            @if ($sesi->status_sesi !== 'terlewat')
                                <form method="POST" action="{{ route('log.session-status', ['id_sesi' => $sesi->id_sesi]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status_sesi" value="terlewat">
                                    <x-button type="submit" variant="secondary" size="sm">Tandai terlewat</x-button>
                                </form>
                            @endif

                            @if ($sesi->status_sesi !== 'diubah')
                                <form method="POST" action="{{ route('log.session-status', ['id_sesi' => $sesi->id_sesi]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status_sesi" value="diubah">
                                    <x-button type="submit" variant="secondary" size="sm">Tandai diubah</x-button>
                                </form>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="mt-4 rounded-[12px] border border-dashed border-line bg-surface p-5 text-sm text-body">
                        Belum ada sesi latihan yang dapat ditandai. Aktivitas tetap dapat dicatat sebagai aktivitas mandiri.
                    </p>
                @endforelse
            </section>
        </div>
    </main>
</x-layouts.app>
