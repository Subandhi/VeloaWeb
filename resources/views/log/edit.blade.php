@php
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

    $nilai = function (string $key, mixed $default = '') : string {
        $data = old($key, $default);

        return is_scalar($data) ? (string) $data : '';
    };

    $formatTanggalInput = function (string $tanggal): string {
        $normal = str_replace('T', ' ', trim($tanggal));

        if ($normal === '') {
            return '';
        }

        return str_replace(' ', 'T', substr($normal, 0, 16));
    };

    $invalid = fn (string $field): bool => $errors->has($field);
    $fieldClass = fn (bool $salah): string => 'mt-1.5 block w-full rounded-[12px] border bg-white px-4 py-3 text-base text-ink shadow-xs transition '
        .'placeholder:text-muted/70 focus-visible:outline-none focus-visible:ring-4 sm:py-2.5 sm:text-sm '
        .($salah
            ? 'border-danger focus-visible:ring-danger/40'
            : 'border-line focus-visible:border-primary focus-visible:ring-primary/25');

    $tanggal = $formatTanggalInput($nilai('tanggal_aktivitas', $aktivitas->tanggal_aktivitas->format('Y-m-d\TH:i')));
    $jarak = $nilai('jarak_km', number_format((float) $aktivitas->jarak_km, 2, '.', ''));
    $durasiMenit = $nilai('durasi_menit', (string) intdiv($aktivitas->durasi_detik, 60));
    $durasiDetik = $nilai('durasi_detik_tambahan', (string) ($aktivitas->durasi_detik % 60));
    $rpeTerpilih = $nilai('rpe', (string) $aktivitas->rpe);
    $sesiTerpilih = $nilai('sesi_id', (string) ($aktivitas->sesi_id ?? ''));
@endphp

<x-layouts.app title="Ubah Catatan Aktivitas — Veloa" description="Ubah tanggal, jarak, durasi, RPE, atau sesi terkait pada catatan aktivitas milikmu.">
    <x-app-nav active="log.*" />

    <main class="mx-auto max-w-4xl px-5 py-8 sm:px-6 sm:py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="label-caps text-primary">Veloa Log</p>
                <h1 class="mt-2 text-2xl font-bold text-ink sm:text-3xl">Ubah Catatan Aktivitas</h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-body">
                    Perbarui data aktivitas milikmu. Metode pencatatan awal dipertahankan dan perubahan
                    hanya disimpan setelah kamu menekan Simpan Perubahan.
                </p>
            </div>

            <x-button href="{{ route('log.index') }}" variant="secondary" size="sm">
                Kembali ke Catat Aktivitas
            </x-button>
        </div>

        @if ($errors->any())
            <div class="mt-6 rounded-[12px] border border-danger/25 bg-danger/5 px-4 py-3 text-sm text-danger" role="alert">
                <p class="font-semibold">Perubahan catatan aktivitas belum dapat disimpan.</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 text-danger/90">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="mt-6 rounded-[12px] border border-line bg-white p-4 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-muted">Catatan yang diubah</p>
                    <p class="numeric mt-1 text-sm font-semibold text-ink">
                        {{ $aktivitas->tanggal_aktivitas->translatedFormat('l, d F Y, H:i') }}
                        · {{ number_format((float) $aktivitas->jarak_km, 2, ',', '.') }} km
                        · {{ $aktivitas->durasiTerformat() }}
                        · RPE {{ $aktivitas->rpe }}/10
                    </p>
                </div>
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $aktivitas->metode_pencatatan === 'record' ? 'bg-primary-100 text-primary-deep' : 'bg-tint text-ink' }}">
                    Metode {{ $labelMetode[$aktivitas->metode_pencatatan] ?? ucfirst($aktivitas->metode_pencatatan) }}
                </span>
            </div>

            @if ($aktivitas->sesiLatihan !== null)
                <p class="mt-3 border-t border-line pt-3 text-xs text-body">
                    Terhubung ke sesi: <strong class="font-semibold text-ink">{{ $aktivitas->sesiLatihan->tujuan_sesi }}</strong>
                    · {{ $aktivitas->sesiLatihan->tanggal_sesi->translatedFormat('d F Y') }}
                    · <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold {{ $badgeStatus[$aktivitas->sesiLatihan->status_sesi] ?? 'bg-tint text-ink' }}">{{ $labelStatus[$aktivitas->sesiLatihan->status_sesi] ?? ucfirst($aktivitas->sesiLatihan->status_sesi) }}</span>
                </p>
            @else
                <p class="mt-3 border-t border-line pt-3 text-xs text-body">Catatan ini merupakan aktivitas mandiri tanpa sesi latihan.</p>
            @endif
        </section>

        <section class="mt-6 rounded-[16px] border border-line bg-white p-5 shadow-card sm:p-7">
            <h2 class="border-b border-line pb-4 text-lg font-bold text-ink">Formulir perubahan aktivitas</h2>

            <form method="POST" action="{{ route('log.update', ['id_aktivitas' => $aktivitas->id_aktivitas]) }}" class="mt-5 space-y-5" novalidate>
                @csrf
                @method('PUT')

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <x-input-label for="edit-tanggal_aktivitas" value="Tanggal dan waktu aktivitas" required />
                        <x-text-input
                            id="edit-tanggal_aktivitas"
                            name="tanggal_aktivitas"
                            type="datetime-local"
                            class="mt-1.5"
                            :value="$tanggal"
                            required
                            :invalid="$invalid('tanggal_aktivitas')"
                            aria-describedby="edit-tanggal-error"
                        />
                        <x-input-error id="edit-tanggal-error" :messages="$errors->get('tanggal_aktivitas')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="edit-sesi_id" value="Sesi latihan (opsional)" />
                        <select
                            id="edit-sesi_id"
                            name="sesi_id"
                            aria-describedby="edit-sesi-hint edit-sesi-error"
                            aria-invalid="{{ $invalid('sesi_id') ? 'true' : 'false' }}"
                            class="{{ $fieldClass($invalid('sesi_id')) }}"
                        >
                            <option value="" @selected($sesiTerpilih === '')>Tanpa sesi (aktivitas mandiri)</option>
                            @foreach ($daftarSesi as $sesi)
                                @php
                                    $sudahDicatatLain = $sesi->id_sesi !== $aktivitas->sesi_id
                                        && in_array($sesi->id_sesi, $idSesiDenganCatatan, true);
                                @endphp
                                <option value="{{ $sesi->id_sesi }}" @selected($sesiTerpilih === (string) $sesi->id_sesi)>
                                    {{ $sesi->tanggal_sesi->translatedFormat('d M Y') }}
                                    · {{ $sesi->waktu_sesi ? substr((string) $sesi->waktu_sesi, 0, 5) : 'Tanpa waktu' }}
                                    · {{ $sesi->tujuan_sesi }}
                                    @if ($sudahDicatatLain)
                                        · sudah dicatat
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        <p id="edit-sesi-hint" class="mt-1.5 text-xs text-muted">
                            Hanya sesi milikmu yang ditampilkan. Satu sesi hanya dapat memiliki satu catatan.
                        </p>
                        <x-input-error id="edit-sesi-error" :messages="$errors->get('sesi_id')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="edit-jarak_km" value="Jarak (km)" required />
                        <x-text-input
                            id="edit-jarak_km"
                            name="jarak_km"
                            type="number"
                            class="mt-1.5 numeric"
                            :value="$jarak"
                            step="0.01"
                            min="0.01"
                            max="99999.99"
                            inputmode="decimal"
                            required
                            :invalid="$invalid('jarak_km')"
                            aria-describedby="edit-jarak-hint edit-jarak-error"
                        />
                        <p id="edit-jarak-hint" class="mt-1.5 text-xs text-muted">Nilai positif, maksimal 2 angka desimal.</p>
                        <x-input-error id="edit-jarak-error" :messages="$errors->get('jarak_km')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="edit-rpe" value="RPE (skala CR-10, 0–10)" required />
                        <select
                            id="edit-rpe"
                            name="rpe"
                            required
                            aria-describedby="edit-rpe-hint edit-rpe-error"
                            aria-invalid="{{ $invalid('rpe') ? 'true' : 'false' }}"
                            class="{{ $fieldClass($invalid('rpe')) }}"
                        >
                            <option value="" disabled @selected($rpeTerpilih === '')>Pilih RPE</option>
                            @for ($rpe = 0; $rpe <= 10; $rpe++)
                                <option value="{{ $rpe }}" @selected($rpeTerpilih === (string) $rpe)>
                                    {{ $rpe }} — {{ $labelRpe[$rpe] }}
                                </option>
                            @endfor
                        </select>
                        <p id="edit-rpe-hint" class="mt-1.5 text-xs text-muted">0 = istirahat, 10 = usaha maksimal.</p>
                        <x-input-error id="edit-rpe-error" :messages="$errors->get('rpe')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="edit-durasi_menit" value="Durasi — menit" required />
                        <x-text-input
                            id="edit-durasi_menit"
                            name="durasi_menit"
                            type="number"
                            class="mt-1.5 numeric"
                            :value="$durasiMenit"
                            step="1"
                            min="0"
                            max="71582788"
                            inputmode="numeric"
                            required
                            :invalid="$invalid('durasi_menit')"
                            aria-describedby="edit-durasi-hint edit-durasi-error"
                        />
                        <x-input-error id="edit-durasi-error" :messages="$errors->get('durasi_menit')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="edit-durasi_detik_tambahan" value="Durasi — detik tambahan (0–59)" />
                        <x-text-input
                            id="edit-durasi_detik_tambahan"
                            name="durasi_detik_tambahan"
                            type="number"
                            class="mt-1.5 numeric"
                            :value="$durasiDetik"
                            step="1"
                            min="0"
                            max="59"
                            inputmode="numeric"
                            :invalid="$invalid('durasi_detik_tambahan')"
                            aria-describedby="edit-durasi-hint edit-detik-error"
                        />
                        <x-input-error id="edit-detik-error" :messages="$errors->get('durasi_detik_tambahan')" class="mt-1.5" />
                    </div>
                </div>

                <p id="edit-durasi-hint" class="text-xs leading-relaxed text-muted">
                    Total durasi harus lebih besar dari 0 detik dan disimpan dalam detik.
                    Metode pencatatan {{ $labelMetode[$aktivitas->metode_pencatatan] ?? ucfirst($aktivitas->metode_pencatatan) }} tidak diubah melalui formulir ini.
                </p>

                <div class="flex flex-wrap items-center gap-3 border-t border-line pt-5">
                    <x-button type="submit" variant="primary">Simpan Perubahan</x-button>
                    <x-button href="{{ route('log.index') }}" variant="secondary">Batal</x-button>
                </div>
            </form>
        </section>
    </main>
</x-layouts.app>
