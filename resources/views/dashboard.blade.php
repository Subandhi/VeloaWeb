<x-layouts.app title="Beranda — Veloa" description="Halaman utama setelah masuk.">
    <x-app-nav active="dashboard" />

    <main class="mx-auto max-w-5xl px-5 py-10 sm:px-6 sm:py-14">
        <p class="label-caps text-primary">Halaman utama</p>
        <h1 class="mt-3 text-3xl font-bold text-ink sm:text-4xl">Halo, {{ $user->name }}</h1>
        <p class="mt-3 max-w-2xl text-base leading-relaxed text-body">
            Kelola target latihanmu dari menu Target Saya, lalu lanjutkan ke rencana latihan
            pada tahap berikutnya.
        </p>

        @php
            $target = $user->targetLatihan;
            $asesmen = $user->asesmenPengguna;
        @endphp

        @if (session('status'))
            <div class="mt-6">
                <x-alert-status :status="session('status')" />
            </div>
        @endif

        <div class="mt-8 grid gap-4 sm:grid-cols-2">
            <div class="rounded-[16px] border border-line bg-white p-6 sm:col-span-2">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold text-ink">Target latihan</h2>
                        @if ($target)
                            <p class="mt-2 text-sm leading-relaxed text-body">
                                Target aktif:
                                <strong class="font-semibold text-ink">
                                    {{ ucfirst($target->olahraga) }}
                                    {{ number_format((float) $target->jarak_target_km, 2, ',', '.') }} km
                                </strong>
                                pada {{ $target->tanggal_perlombaan->translatedFormat('d F Y') }}.
                            </p>
                            @unless ($target->sudahLewat())
                                <p class="numeric mt-1 text-sm text-muted">
                                    {{ $target->hariMenujuPerlombaan() }} hari menuju perlombaan.
                                </p>
                            @endunless
                        @else
                            <p class="mt-2 text-sm leading-relaxed text-body">
                                Kamu belum menentukan target latihan. Tentukan target agar rencana
                                latihan dapat disusun pada tahap berikutnya.
                            </p>
                        @endif
                    </div>

                    <x-button href="{{ route('goal.index') }}" variant="{{ $target ? 'secondary' : 'primary' }}" size="sm">
                        {{ $target ? 'Lihat Target Saya' : 'Tentukan target' }}
                    </x-button>
                </div>
            </div>

            <div class="rounded-[16px] border border-line bg-white p-6">
                <h2 class="text-base font-semibold text-ink">Status asesmen</h2>
                <p class="mt-2 text-sm leading-relaxed text-body">
                    @if ($user->hasCompletedAssessment())
                        Asesmen awal sudah selesai pada
                        {{ $asesmen->tanggal_asesmen->translatedFormat('d F Y') }}.
                    @else
                        Asesmen kemampuan awal belum diselesaikan.
                    @endif
                </p>
                @unless ($user->hasCompletedAssessment())
                    <a href="{{ route('onboarding.show') }}" class="mt-4 inline-flex text-sm font-semibold text-primary hover:text-primary-deep">
                        Isi asesmen sekarang
                    </a>
                @endunless
            </div>

            <div class="rounded-[16px] border border-line bg-white p-6">
                <h2 class="text-base font-semibold text-ink">Akun</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted">Nama</dt>
                        <dd class="text-right font-medium text-ink">{{ $user->name }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted">Email</dt>
                        <dd class="text-right font-medium text-ink">{{ $user->email }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="mt-8 rounded-[16px] border border-line bg-surface p-6">
            <h2 class="text-base font-semibold text-ink">Lingkup pekerjaan saat ini</h2>
            <p class="mt-2 text-sm leading-relaxed text-body">
                Yang sudah berjalan: Landing Page, Login, Register, skema database Sprint 1,
                Veloa Goal (Target Saya), Veloa Gap (Jarak ke Target), Veloa Journey (Perjalanan Latihan),
                Veloa Today (Latihan Hari Ini), dan Veloa Log (Catat Aktivitas) untuk pencatatan manual
                atau Record, riwayat aktivitas, serta penandaan status sesi.
            </p>
        </div>
    </main>
</x-layouts.app>
