<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'Masuk — Veloa' }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-surface font-sans text-ink antialiased">
        <div class="grid min-h-screen lg:grid-cols-[minmax(0,520px)_1fr]">
            {{-- Panel brand: hanya tampil di layar besar --}}
            <aside class="relative isolate hidden flex-col justify-between overflow-hidden bg-primary-deep p-10 text-white lg:flex xl:p-12">
                <img
                    src="/images/hero/{{ $image ?? 'trail-lake-runner' }}.webp"
                    alt=""
                    class="absolute inset-0 -z-20 h-full w-full object-cover"
                    width="1440"
                    height="961"
                    loading="eager"
                    decoding="async"
                >
                <div class="absolute inset-0 -z-10 bg-gradient-to-b from-primary-deep/85 via-primary-deep/75 to-primary-deep/95" aria-hidden="true"></div>

                <x-brand-logo :href="route('landing')" variant="light" size="md" />

                <div class="max-w-sm">
                    <p class="font-heading text-3xl font-bold leading-tight xl:text-4xl">
                        {{ $headline ?? 'Lari adaptif, terarah, dan realistis bersama Veloa.' }}
                    </p>
                    <p class="mt-4 text-sm leading-relaxed text-on-dark xl:text-base">
                        Tetapkan target, ikuti rencana mingguan, catat setiap sesi, dan tinjau perkembangan
                        latihanmu dengan panduan yang menyesuaikan kemampuan saat ini.
                    </p>
                </div>

                <div class="space-y-4">
                    <ul class="space-y-2 text-sm text-on-dark">
                        @foreach (['Target latihan yang jelas', 'Rencana bertahap per minggu', 'Catatan aktivitas dan tinjauan'] as $item)
                            <li class="flex items-start gap-2">
                                <span class="mt-1.5 inline-block size-1.5 shrink-0 rounded-full bg-lime" aria-hidden="true"></span>
                                {{ $item }}
                            </li>
                        @endforeach
                    </ul>

                    <p class="border-t border-white/15 pt-4 text-xs text-on-dark/80">
                        Veloa adalah alat bantu perencanaan dan pemantauan latihan, bukan pengganti
                        pemeriksaan atau nasihat tenaga medis.
                    </p>
                </div>
            </aside>

            {{-- Panel formulir --}}
            <main class="flex flex-col items-center justify-center px-5 py-10 sm:px-8">
                <div class="w-full max-w-[420px]">
                    <div class="mb-8 flex items-center justify-between gap-4 lg:hidden">
                        <x-brand-logo :href="route('landing')" size="md" />
                        <a href="{{ route('landing') }}" class="text-sm font-medium text-muted hover:text-primary">
                            Beranda
                        </a>
                    </div>

                    <div class="rounded-[16px] border border-line bg-white p-6 shadow-card sm:p-8">
                        {{ $slot }}
                    </div>

                    <p class="mt-6 text-center text-xs text-muted">
                        <a href="{{ route('landing') }}" class="hover:text-primary">&larr; Kembali ke Landing Page</a>
                    </p>
                </div>
            </main>
        </div>
    </body>
</html>
