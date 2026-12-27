@php
    $tampilkanFormulir = $modeAsesmenUlang || $errors->any();

    $initial = [
        'pengalaman' => old('pengalaman', $asesmen->pengalaman ?? ''),
        'riwayat_latihan' => old('riwayat_latihan', $asesmen->riwayat_latihan ?? ''),
        'ketersediaan_waktu' => old('ketersediaan_waktu', $asesmen->ketersediaan_waktu ?? ''),
    ];

    $labelOlahraga = [
        'lari' => 'Lari',
        'bersepeda' => 'Bersepeda',
        'renang' => 'Renang',
    ];
@endphp

<x-layouts.app title="Jarak ke Target — Veloa" description="Lihat profil kemampuan saat ini, jarak menuju target, estimasi waktu persiapan, dan lakukan asesmen ulang.">
    <x-app-nav active="gap.*" />

    <main class="mx-auto max-w-4xl px-5 py-8 sm:px-6 sm:py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="label-caps text-primary">Veloa Gap</p>
                <h1 class="mt-2 text-2xl font-bold text-ink sm:text-3xl">Jarak ke Target</h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-body">
                    Bandingkan profil kemampuan saat ini dengan target latihanmu, lihat sisa waktu
                    persiapan, dan perbarui asesmen kapan saja.
                </p>
            </div>
        </div>

        <div class="mt-6">
            <x-alert-status :status="session('status')" />
        </div>

        @if ($errors->any())
            <div class="mt-4 rounded-[12px] border border-danger/25 bg-danger/5 px-4 py-3 text-sm text-danger" role="alert">
                <p class="font-semibold">Data asesmen belum dapat disimpan.</p>
                <p class="mt-1 text-danger/90">Periksa kembali kolom yang ditandai, lalu simpan lagi.</p>
            </div>
        @endif

        @if ($tampilkanFormulir)
            {{-- ============ FORMULIR ASESMEN ULANG ============ --}}
            <section class="mt-6 rounded-[16px] border border-line bg-white p-5 shadow-card sm:p-7">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
                    <h2 class="text-base font-semibold text-ink">
                        {{ $asesmen === null ? 'Lengkapi asesmen kemampuan' : 'Asesmen ulang kemampuan' }}
                    </h2>
                    <a href="{{ route('gap.index') }}" class="text-sm font-medium text-muted hover:text-primary">
                        Batalkan asesmen ulang
                    </a>
                </div>

                <form method="POST" action="{{ route('gap.reassess') }}" class="mt-5 space-y-5" novalidate>
                    @csrf

                    <div>
                        <x-input-label for="pengalaman" value="Pengalaman latihan" required />
                        <x-text-input
                            id="pengalaman"
                            name="pengalaman"
                            type="text"
                            class="mt-1.5"
                            :value="$initial['pengalaman']"
                            maxlength="30"
                            placeholder="Contoh: Pemula (6 bulan)"
                            required
                            :invalid="$errors->has('pengalaman')"
                            aria-describedby="pengalaman-error pengalaman-hint"
                        />
                        <p id="pengalaman-hint" class="mt-1.5 text-xs text-muted">Maksimal 30 karakter.</p>
                        <x-input-error id="pengalaman-error" :messages="$errors->get('pengalaman')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="riwayat_latihan" value="Riwayat latihan" required />
                        <textarea
                            id="riwayat_latihan"
                            name="riwayat_latihan"
                            rows="4"
                            required
                            aria-describedby="riwayat-error"
                            aria-invalid="{{ $errors->has('riwayat_latihan') ? 'true' : 'false' }}"
                            placeholder="Contoh: Lari rutin 3 kali seminggu, jarak terjauh 8 km dalam 50 menit."
                            class="mt-1.5 block w-full rounded-[12px] border bg-white px-4 py-3 text-base text-ink shadow-xs transition
                                   placeholder:text-muted/70 focus-visible:outline-none focus-visible:ring-4 sm:py-2.5 sm:text-sm
                                   {{ $errors->has('riwayat_latihan')
                                        ? 'border-danger focus-visible:ring-danger/40'
                                        : 'border-line focus-visible:border-primary focus-visible:ring-primary/25' }}"
                        >{{ $initial['riwayat_latihan'] }}</textarea>
                        <x-input-error id="riwayat-error" :messages="$errors->get('riwayat_latihan')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="ketersediaan_waktu" value="Ketersediaan waktu latihan" required />
                        <x-text-input
                            id="ketersediaan_waktu"
                            name="ketersediaan_waktu"
                            type="text"
                            class="mt-1.5"
                            :value="$initial['ketersediaan_waktu']"
                            maxlength="255"
                            placeholder="Contoh: 3 hari per minggu, 45 menit per sesi"
                            required
                            :invalid="$errors->has('ketersediaan_waktu')"
                            aria-describedby="ketersediaan-error"
                        />
                        <x-input-error id="ketersediaan-error" :messages="$errors->get('ketersediaan_waktu')" class="mt-1.5" />
                    </div>

                    <div class="flex flex-wrap items-center gap-3 border-t border-line pt-5">
                        <x-button type="submit" variant="primary">Simpan asesmen</x-button>
                        <x-button href="{{ route('gap.index') }}" variant="secondary">Batal</x-button>
                    </div>
                </form>
            </section>
        @elseif ($asesmen === null || $target === null)
            {{-- ============ DATA BELUM LENGKAP ============ --}}
            <section class="mt-6 rounded-[16px] border border-line bg-white p-6 shadow-card sm:p-8">
                <h2 class="text-lg font-bold text-ink">Data belum lengkap untuk analisis jarak ke target</h2>
                <p class="mt-2 text-sm leading-relaxed text-body">
                    Untuk menampilkan profil kemampuan, estimasi waktu persiapan, dan perbandingan target,
                    pastikan data asesmen dan target latihan sudah tersedia.
                </p>

                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-[12px] border border-line bg-surface p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-muted">1. Asesmen kemampuan</p>
                        @if ($asesmen === null)
                            <p class="mt-1.5 text-sm text-body">Belum tersedia. Lengkapi pengalaman, riwayat latihan, dan ketersediaan waktu.</p>
                            <div class="mt-4">
                                <x-button href="{{ route('gap.index', ['asesmen_ulang' => 1]) }}" variant="primary" size="sm">
                                    Isi asesmen sekarang
                                </x-button>
                            </div>
                        @else
                            <p class="mt-1.5 text-sm font-medium text-on-lime">Sudah tersedia ({{ $asesmen->pengalaman }}).</p>
                        @endif
                    </div>

                    <div class="rounded-[12px] border border-line bg-surface p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-muted">2. Target latihan</p>
                        @if ($target === null)
                            <p class="mt-1.5 text-sm text-body">Belum tersedia. Tentukan olahraga, jarak, tanggal lomba, dan target waktu.</p>
                            <div class="mt-4">
                                <x-button href="{{ route('goal.index') }}" variant="primary" size="sm">
                                    Tentukan target di Target Saya
                                </x-button>
                            </div>
                        @else
                            <p class="mt-1.5 text-sm font-medium text-on-lime">
                                Sudah tersedia ({{ $labelOlahraga[$target->olahraga] ?? ucfirst($target->olahraga) }} {{ number_format((float) $target->jarak_target_km, 2, ',', '.') }} km).
                            </p>
                        @endif
                    </div>
                </div>
            </section>
        @else
            {{-- ============ RINGKASAN VELOA GAP ============ --}}
            <div class="mt-6 space-y-6">
                {{-- 1. Profil Kemampuan Saat Ini --}}
                <section class="overflow-hidden rounded-[16px] border border-line bg-white shadow-card">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-tint/60 px-5 py-4 sm:px-7">
                        <div>
                            <p class="label-caps text-primary">Profil kemampuan saat ini</p>
                            <h2 class="mt-1 text-lg font-bold text-ink">{{ $asesmen->pengalaman }}</h2>
                        </div>
                        <x-button href="{{ route('gap.index', ['asesmen_ulang' => 1]) }}" variant="secondary" size="sm">
                            Asesmen ulang
                        </x-button>
                    </div>

                    <dl class="grid gap-x-6 gap-y-4 px-5 py-6 sm:grid-cols-2 sm:px-7">
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Riwayat latihan</dt>
                            <dd class="mt-1 whitespace-pre-line text-sm leading-relaxed text-ink">{{ $asesmen->riwayat_latihan }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Ketersediaan waktu</dt>
                            <dd class="mt-1 text-sm font-semibold text-ink">{{ $asesmen->ketersediaan_waktu }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Terakhir diperbarui</dt>
                            <dd class="mt-1 text-sm font-semibold text-ink">{{ $asesmen->tanggal_asesmen->translatedFormat('d F Y, H:i') }}</dd>
                        </div>
                    </dl>
                </section>

                {{-- 2. Jarak Menuju Target --}}
                <section class="overflow-hidden rounded-[16px] border border-line bg-white shadow-card">
                    <div class="border-b border-line px-5 py-4 sm:px-7">
                        <p class="label-caps text-primary">Perbandingan</p>
                        <h2 class="mt-1 text-lg font-bold text-ink">Jarak menuju target</h2>
                    </div>

                    <div class="grid gap-4 px-5 py-6 sm:grid-cols-2 sm:px-7">
                        <div class="rounded-[12px] border border-line bg-surface p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-muted">Kondisi saat ini (asesmen)</p>
                            <p class="mt-2 text-sm font-semibold text-ink">{{ $asesmen->pengalaman }}</p>
                            <p class="mt-1 text-xs leading-relaxed text-body">{{ $asesmen->ketersediaan_waktu }}</p>
                        </div>

                        <div class="rounded-[12px] border border-line bg-surface p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-muted">Target latihan aktif</p>
                            <p class="numeric mt-2 text-sm font-semibold text-ink">
                                {{ $labelOlahraga[$target->olahraga] ?? ucfirst($target->olahraga) }} — {{ number_format((float) $target->jarak_target_km, 2, ',', '.') }} km
                            </p>
                            <p class="numeric mt-1 text-xs text-body">
                                Target waktu {{ $target->targetWaktuTerformat() }} · {{ $target->tanggal_perlombaan->translatedFormat('d F Y') }}
                            </p>
                        </div>
                    </div>

                    <div class="border-t border-line bg-surface/60 px-5 py-4 text-xs leading-relaxed text-muted sm:px-7">
                        Riwayat latihan tersimpan dalam bentuk deskripsi teks bebas sehingga jarak kemampuan numerik
                        belum dapat dihitung secara otomatis. Sistem tidak menghasilkan angka jarak kemampuan fiktif.
                    </div>
                </section>

                {{-- 3. Estimasi Kecukupan Waktu Persiapan & 4. Kewajaran + Alternatif --}}
                <div class="grid gap-6 sm:grid-cols-2">
                    <section class="rounded-[16px] border border-line bg-white p-5 shadow-card sm:p-6">
                        <p class="label-caps text-primary">Waktu persiapan</p>
                        <h2 class="mt-1 text-lg font-bold text-ink">Estimasi waktu tersedia</h2>

                        <div class="mt-4">
                            @if ($estimasi['sudah_lewat'])
                                <p class="numeric text-3xl font-bold text-muted">—</p>
                                <p class="mt-1 text-sm text-body">
                                    Tanggal perlombaan sudah lewat {{ abs($estimasi['hari_tersisa']) }} hari.
                                </p>
                            @elseif ($estimasi['hari_tersisa'] === 0)
                                <p class="numeric text-3xl font-bold text-primary">Hari ini</p>
                                <p class="mt-1 text-sm text-body">Perlombaan berlangsung hari ini.</p>
                            @else
                                <p class="numeric text-3xl font-bold text-primary-deep">
                                    {{ $estimasi['hari_tersisa'] }} <span class="text-base font-semibold">hari</span>
                                </p>
                                <p class="numeric mt-1 text-sm text-body">
                                    Setara {{ $estimasi['minggu_tersisa'] }} minggu {{ $estimasi['sisa_hari_minggu'] }} hari menuju perlombaan.
                                </p>
                            @endif
                        </div>

                        <p class="mt-4 border-t border-line pt-3 text-xs leading-relaxed text-muted">
                            Kecukupan waktu bersifat individual dan bergantung pada riwayat latihan serta ketersediaan waktumu.
                            Penilaian kecukupan numerik belum ditentukan karena tidak ada ambang minimum universal.
                        </p>
                    </section>

                    <section class="rounded-[16px] border border-line bg-white p-5 shadow-card sm:p-6">
                        <p class="label-caps text-primary">Kewajaran &amp; saran</p>
                        <h2 class="mt-1 text-lg font-bold text-ink">Alternatif target</h2>

                        <p class="mt-2 text-sm leading-relaxed text-body">
                            Jika waktu persiapan terasa singkat atau jadwal latihanmu terbatas, pertimbangkan
                            alternatif berikut sebelum menyusun rencana latihan:
                        </p>

                        <ul class="mt-3 list-disc space-y-1.5 pl-5 text-sm text-body">
                            <li>Mengubah tanggal perlombaan menjadi lebih jauh agar waktu persiapan lebih panjang.</li>
                            <li>Memilih jarak target yang lebih pendek sesuai pengalaman dan ketersediaan waktu saat ini.</li>
                        </ul>

                        <div class="mt-5 border-t border-line pt-4">
                            <x-button href="{{ route('goal.index', ['ubah' => 1]) }}" variant="secondary" size="sm">
                                Ubah target di Veloa Goal
                            </x-button>
                        </div>
                    </section>
                </div>
            </div>
        @endif
    </main>
</x-layouts.app>
