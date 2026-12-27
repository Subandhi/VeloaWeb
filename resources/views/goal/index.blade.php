@php
    // Nilai awal formulir: data lama (setelah validasi gagal) > target tersimpan > kosong.
    $initial = [
        'olahraga' => old('olahraga', $target->olahraga ?? ''),
        'jarak_target_km' => old('jarak_target_km', isset($target) ? number_format((float) $target->jarak_target_km, 2, '.', '') : ''),
        'tanggal_perlombaan' => old('tanggal_perlombaan', isset($target) ? $target->tanggal_perlombaan->format('Y-m-d') : ''),
        'target_waktu' => old('target_waktu', isset($target) ? substr((string) $target->target_waktu, 0, 5) : ''),
    ];

    $labelOlahraga = [
        'lari' => 'Lari',
        'bersepeda' => 'Bersepeda',
        'renang' => 'Renang',
    ];

    $tampilkanFormulir = $target === null || $modeUbah;
@endphp

<x-layouts.app title="Target Saya — Veloa" description="Tentukan target latihan dan pantau hitung mundur menuju perlombaan.">
    <x-app-nav active="goal.*" />

    <main class="mx-auto max-w-4xl px-5 py-8 sm:px-6 sm:py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="label-caps text-primary">Veloa Goal</p>
                <h1 class="mt-2 text-2xl font-bold text-ink sm:text-3xl">Target Saya</h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-body">
                    Tentukan olahraga, jarak, tanggal perlombaan, dan target waktu. Satu akun
                    memiliki satu target aktif yang bisa kamu ubah kapan saja.
                </p>
            </div>
        </div>

        <div class="mt-6">
            <x-alert-status :status="session('status')" />
        </div>

        {{-- Pesan ringkas bila ada data yang belum lolos validasi --}}
        @if ($errors->any())
            <div class="mt-4 rounded-[12px] border border-danger/25 bg-danger/5 px-4 py-3 text-sm text-danger" role="alert">
                <p class="font-semibold">Data target belum dapat disimpan.</p>
                <p class="mt-1 text-danger/90">Periksa kembali kolom yang ditandai, lalu simpan lagi.</p>
            </div>
        @endif

        @if ($tampilkanFormulir)
            {{-- ============ FORMULIR ============ --}}
            <section class="mt-6 rounded-[16px] border border-line bg-white p-5 shadow-card sm:p-7">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
                    <h2 class="text-base font-semibold text-ink">
                        {{ $target === null ? 'Tentukan target latihan' : 'Ubah target latihan' }}
                    </h2>
                    @if ($modeUbah)
                        <a href="{{ route('goal.index') }}" class="text-sm font-medium text-muted hover:text-primary">
                            Batalkan perubahan
                        </a>
                    @endif
                </div>

                <form method="POST" action="{{ route('goal.store') }}" class="mt-5 space-y-5" novalidate>
                    @csrf

                    {{-- Olahraga --}}
                    <div>
                        <x-input-label for="olahraga" value="Olahraga" required />
                        <select
                            id="olahraga"
                            name="olahraga"
                            required
                            aria-describedby="olahraga-error"
                            aria-invalid="{{ $errors->has('olahraga') ? 'true' : 'false' }}"
                            class="mt-1.5 block w-full rounded-[12px] border bg-white px-4 py-3 text-base text-ink shadow-xs transition
                                   focus-visible:outline-none focus-visible:ring-4 sm:py-2.5 sm:text-sm
                                   {{ $errors->has('olahraga')
                                        ? 'border-danger focus-visible:ring-danger/40'
                                        : 'border-line focus-visible:border-primary focus-visible:ring-primary/25' }}"
                        >
                            <option value="" disabled @selected($initial['olahraga'] === '')>Pilih olahraga</option>
                            @foreach ($olahragaOptions as $opsi)
                                <option value="{{ $opsi }}" @selected($initial['olahraga'] === $opsi)>{{ $labelOlahraga[$opsi] ?? ucfirst($opsi) }}</option>
                            @endforeach
                        </select>
                        <x-input-error id="olahraga-error" :messages="$errors->get('olahraga')" class="mt-1.5" />
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        {{-- Jarak target --}}
                        <div>
                            <x-input-label for="jarak_target_km" value="Jarak target (km)" required />
                            <x-text-input
                                id="jarak_target_km"
                                name="jarak_target_km"
                                type="number"
                                class="mt-1.5"
                                :value="$initial['jarak_target_km']"
                                step="0.01"
                                min="0.01"
                                max="9999.99"
                                inputmode="decimal"
                                placeholder="Contoh: 10.50"
                                required
                                :invalid="$errors->has('jarak_target_km')"
                                aria-describedby="jarak-error"
                            />
                            <x-input-error id="jarak-error" :messages="$errors->get('jarak_target_km')" class="mt-1.5" />
                        </div>

                        {{-- Tanggal perlombaan --}}
                        <div>
                            <x-input-label for="tanggal_perlombaan" value="Tanggal perlombaan" required />
                            <x-text-input
                                id="tanggal_perlombaan"
                                name="tanggal_perlombaan"
                                type="date"
                                class="mt-1.5"
                                :value="$initial['tanggal_perlombaan']"
                                required
                                :invalid="$errors->has('tanggal_perlombaan')"
                                aria-describedby="tanggal-error"
                            />
                            <x-input-error id="tanggal-error" :messages="$errors->get('tanggal_perlombaan')" class="mt-1.5" />
                        </div>
                    </div>

                    {{-- Target waktu --}}
                    <div class="sm:max-w-[50%]">
                        <x-input-label for="target_waktu" value="Target waktu (jam : menit)" required />
                        <x-text-input
                            id="target_waktu"
                            name="target_waktu"
                            type="time"
                            class="mt-1.5"
                            :value="$initial['target_waktu']"
                            required
                            :invalid="$errors->has('target_waktu')"
                            aria-describedby="waktu-error waktu-hint"
                        />
                        <p id="waktu-hint" class="mt-1.5 text-xs text-muted">
                            Perkiraan waktu yang ingin kamu capai pada perlombaan.
                        </p>
                        <x-input-error id="waktu-error" :messages="$errors->get('target_waktu')" class="mt-1.5" />
                    </div>

                    <div class="flex flex-wrap items-center gap-3 border-t border-line pt-5">
                        <x-button type="submit" variant="primary">
                            {{ $target === null ? 'Simpan target' : 'Simpan perubahan' }}
                        </x-button>
                        @if ($modeUbah)
                            <x-button href="{{ route('goal.index') }}" variant="secondary">Batal</x-button>
                        @endif
                    </div>
                </form>
            </section>
        @else
            {{-- ============ RINGKASAN + HITUNG MUNDUR ============ --}}
            @php
                $hari = $target->hariMenujuPerlombaan();
                $sudahLewat = $target->sudahLewat();
            @endphp

            <section class="mt-6 overflow-hidden rounded-[16px] border border-line bg-white shadow-card">
                <div class="border-b border-line bg-tint/60 px-5 py-4 sm:px-7">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="label-caps text-primary">Target aktif</p>
                            <h2 class="mt-1 text-lg font-bold text-ink">{{ $labelOlahraga[$target->olahraga] ?? ucfirst($target->olahraga) }}</h2>
                        </div>
                        <x-button href="{{ route('goal.index', ['ubah' => 1]) }}" variant="secondary" size="sm">
                            Ubah target
                        </x-button>
                    </div>
                </div>

                {{-- Hitung mundur --}}
                <div class="border-b border-line px-5 py-6 sm:px-7">
                    @if ($sudahLewat)
                        <p class="numeric text-4xl font-bold text-muted">—</p>
                        <p class="mt-1 text-sm text-body">
                            Tanggal perlombaan sudah lewat {{ abs($hari) }} hari. Ubah target bila ingin menyiapkan lomba berikutnya.
                        </p>
                    @elseif ($hari === 0)
                        <p class="numeric text-4xl font-bold text-primary">Hari ini</p>
                        <p class="mt-1 text-sm text-body">Perlombaan berlangsung hari ini. Tetap jaga ritme dan hidrasi.</p>
                    @else
                        <p class="numeric text-4xl font-bold text-primary-deep">{{ $hari }} <span class="text-lg font-semibold">hari lagi</span></p>
                        <p class="mt-1 text-sm text-body">Hitung mundur menuju tanggal perlombaan.</p>
                    @endif
                </div>

                {{-- Rincian target --}}
                <dl class="grid gap-x-6 gap-y-4 px-5 py-6 sm:grid-cols-2 sm:px-7">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Olahraga</dt>
                        <dd class="mt-1 text-base font-semibold text-ink">{{ $labelOlahraga[$target->olahraga] ?? ucfirst($target->olahraga) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Jarak target</dt>
                        <dd class="numeric mt-1 text-base font-semibold text-ink">{{ number_format((float) $target->jarak_target_km, 2, ',', '.') }} km</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Tanggal perlombaan</dt>
                        <dd class="mt-1 text-base font-semibold text-ink">{{ $target->tanggal_perlombaan->translatedFormat('l, d F Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Target waktu</dt>
                        <dd class="numeric mt-1 text-base font-semibold text-ink">{{ $target->targetWaktuTerformat() }}</dd>
                    </div>
                </dl>
            </section>

            <p class="mt-4 text-xs leading-relaxed text-muted">
                Ringkasan ini dihitung dari data target yang tersimpan. Perubahan target langsung
                memperbarui ringkasan dan hitung mundur.
            </p>
        @endif
    </main>
</x-layouts.app>
