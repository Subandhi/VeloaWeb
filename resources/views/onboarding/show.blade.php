@php
    $initial = [
        'pengalaman' => old('pengalaman', $asesmen->pengalaman ?? ''),
        'riwayat_latihan' => old('riwayat_latihan', $asesmen->riwayat_latihan ?? ''),
        'ketersediaan_waktu' => old('ketersediaan_waktu', $asesmen->ketersediaan_waktu ?? ''),
    ];
@endphp

<x-layouts.app title="Asesmen — Veloa" description="Asesmen awal Veloa untuk profil kemampuan.">
    <div class="mx-auto flex min-h-screen max-w-3xl flex-col justify-center px-5 py-12 sm:px-6">
        <x-brand-logo :href="route('landing')" size="md" />

        <div class="mt-8 rounded-[24px] border border-line bg-white p-6 shadow-card sm:p-10">
            <p class="label-caps text-primary">Veloa Start</p>
            <h1 class="mt-3 text-2xl font-bold text-ink sm:text-3xl">Asesmen kemampuan awal</h1>
            <p class="mt-3 text-sm leading-relaxed text-body">
                Lengkapi pengalaman, riwayat latihan, dan ketersediaan waktu. Hasil asesmen
                dipakai untuk menyusun profil kemampuan dan rencana latihan yang sesuai.
            </p>

            @if ($errors->any())
                <div class="mt-5 rounded-[12px] border border-danger/25 bg-danger/5 px-4 py-3 text-sm text-danger" role="alert">
                    <p class="font-semibold">Data asesmen belum dapat disimpan.</p>
                    <p class="mt-1 text-danger/90">Periksa kembali kolom yang ditandai, lalu simpan lagi.</p>
                </div>
            @endif

            <form method="POST" action="{{ route('onboarding.store') }}" class="mt-6 space-y-5" novalidate>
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
                    <x-button href="{{ route('dashboard') }}" variant="secondary">Ke halaman utama</x-button>
                </div>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="mt-4">
                @csrf
                <x-button type="submit" variant="secondary" size="sm">Keluar</x-button>
            </form>
        </div>
    </div>
</x-layouts.app>
