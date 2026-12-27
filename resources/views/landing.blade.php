<x-layouts.app
    title="Veloa — Perencanaan dan pemantauan latihan endurance"
    description="Veloa membantu kamu menentukan target lari, mengikuti rencana latihan bertahap, mencatat aktivitas, dan memantau perkembangan secara mandiri."
>
    {{-- ============ HEADER ============ --}}
    <header
        data-site-header
        data-transparent="true"
        data-scrolled="false"
        class="site-header fixed inset-x-0 top-0 z-40 border-b border-transparent bg-transparent transition-colors duration-300"
    >
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-5 sm:px-6 lg:h-20">
            <a href="{{ route('landing') }}" class="relative flex items-center" aria-label="Veloa, ke beranda">
                {{-- Dua logo bertumpuk: putih di atas hero, berwarna setelah digulir --}}
                <img src="{{ asset('images/brand/veloa-lockup-light.png') }}" alt="Veloa"
                     class="header-logo header-logo--light h-7 w-auto select-none sm:h-8"
                     width="576" height="128" decoding="async">
                <img src="{{ asset('images/brand/veloa-lockup.png') }}" alt=""
                     class="header-logo header-logo--dark absolute inset-y-0 left-0 h-7 w-auto select-none sm:h-8"
                     width="576" height="128" decoding="async" aria-hidden="true">
            </a>

            <nav class="hidden items-center gap-1 md:flex" aria-label="Navigasi utama">
                @foreach ([
                    ['#beranda', 'Beranda'],
                    ['#cara-kerja', 'Cara Kerja'],
                    ['#fitur', 'Fitur'],
                    ['#tentang', 'Tentang Veloa'],
                ] as [$href, $label])
                    <a href="{{ $href }}"
                       class="nav-link rounded-lg px-3 py-2 text-sm font-medium text-white/85 transition hover:bg-white/10 hover:text-white">
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2 sm:gap-3">
                @auth
                    <x-button href="{{ route('dashboard') }}" variant="lime" size="sm">Buka Aplikasi</x-button>
                @else
                    <a href="{{ route('login') }}"
                       class="nav-link hidden rounded-[12px] px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/10 sm:inline-flex">
                        Masuk
                    </a>
                    <x-button href="{{ route('register') }}" variant="lime" size="sm" class="hidden sm:inline-flex">
                        Daftar
                    </x-button>

                    {{-- Menu mobile --}}
                    <details data-mobile-menu class="relative md:hidden">
                        <summary class="nav-icon flex size-10 cursor-pointer list-none items-center justify-center rounded-[12px] text-white transition hover:bg-white/10 marker:hidden" aria-label="Buka menu">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                <path d="M4 7h16M4 12h16M4 17h16" />
                            </svg>
                        </summary>
                        <div class="absolute right-0 top-12 w-56 overflow-hidden rounded-[16px] border border-line bg-white p-2 shadow-pop">
                            @foreach ([
                                ['#beranda', 'Beranda'],
                                ['#cara-kerja', 'Cara Kerja'],
                                ['#fitur', 'Fitur'],
                                ['#tentang', 'Tentang Veloa'],
                            ] as [$href, $label])
                                <a href="{{ $href }}" class="block rounded-lg px-3 py-2.5 text-sm font-medium text-body hover:bg-tint hover:text-primary-deep">{{ $label }}</a>
                            @endforeach
                            <div class="mt-2 space-y-1 border-t border-line pt-2">
                                <a href="{{ route('login') }}" class="block rounded-lg px-3 py-2.5 text-sm font-semibold text-primary hover:bg-tint">Masuk</a>
                                <a href="{{ route('register') }}" class="block rounded-lg bg-lime px-3 py-2.5 text-sm font-semibold text-on-lime-strong">Daftar</a>
                            </div>
                        </div>
                    </details>
                @endauth
            </div>
        </div>
    </header>

    <main>
        {{-- ============ HERO ============ --}}
        <section id="beranda" class="relative isolate overflow-hidden bg-primary-deep text-white">
            <img
                src="/images/hero/hero-race-start.webp"
                alt=""
                class="absolute inset-0 -z-20 h-full w-full object-cover object-center"
                width="1440" height="984" loading="eager" fetchpriority="high" decoding="async"
            >
            <div class="absolute inset-0 -z-10 bg-gradient-to-r from-primary-deep/97 via-primary-deep/88 to-primary-deep/45" aria-hidden="true"></div>
            <div class="absolute inset-0 -z-10 bg-gradient-to-t from-primary-deep/85 via-transparent to-primary-deep/40" aria-hidden="true"></div>

            <div class="mx-auto grid max-w-6xl items-center gap-12 px-5 pb-16 pt-28 sm:px-6 sm:pb-20 sm:pt-32 lg:grid-cols-[1.05fr_0.95fr] lg:gap-16 lg:pb-28 lg:pt-36">
                <div>
                    <p class="label-caps inline-flex items-center gap-2 rounded-full border border-lime/40 bg-lime/10 px-3 py-1.5 text-lime">
                        <span class="inline-block size-1.5 rounded-full bg-lime" aria-hidden="true"></span>
                        Digital self-coaching endurance
                    </p>

                    <h1 class="mt-5 text-4xl font-bold leading-[1.1] tracking-tight sm:text-5xl lg:text-[3.4rem]">
                        Latihan endurance yang
                        <span class="relative inline-block">
                            <span class="relative z-10 text-lime">terarah</span>
                        </span>
                        sesuai kemampuanmu.
                    </h1>

                    <p class="mt-5 max-w-lg text-base leading-relaxed text-on-dark sm:text-lg">
                        Veloa membantumu menentukan target latihan, memahami kemampuan awal, mengikuti
                        rencana mingguan, mencatat setiap sesi, dan memantau perkembangan — semuanya
                        dalam satu alur yang mudah diikuti.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        @auth
                            <x-button href="{{ route('dashboard') }}" variant="lime" size="lg">Lanjut ke Aplikasi</x-button>
                        @else
                            <x-button href="{{ route('register') }}" variant="lime" size="lg">Mulai dari Sini</x-button>
                            <x-button href="{{ route('login') }}" variant="glass" size="lg">Sudah punya akun? Masuk</x-button>
                        @endauth
                    </div>

                    <p class="mt-6 max-w-md text-xs leading-relaxed text-on-dark/75">
                        Gratis untuk memulai. Veloa bukan pengganti pemeriksaan medis atau
                        pendampingan pelatih profesional.
                    </p>
                </div>

                {{-- Kartu contoh rencana (ilustrasi, bukan data pengguna) --}}
                <div class="relative">
                    <div class="rounded-[24px] border border-white/15 bg-white/10 p-5 backdrop-blur-md sm:p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="label-caps text-on-dark/80">Contoh rencana</p>
                                <h2 class="mt-1.5 font-heading text-xl font-bold text-white sm:text-2xl">Minggu ke-3 dari 9</h2>
                            </div>
                            <span class="shrink-0 rounded-full bg-lime px-3 py-1 text-xs font-semibold text-on-lime-strong">Fase dasar</span>
                        </div>

                        <div class="mt-5 space-y-2.5">
                            @foreach ([
                                ['Senin', 'Lari santai', '30 menit · RPE 3', false],
                                ['Rabu', 'Interval ringan', '5 × 2 menit · RPE 6', false],
                                ['Jumat', 'Lari santai', '25 menit · RPE 3', true],
                                ['Minggu', 'Long run', '10 km · RPE 4', false],
                            ] as [$day, $title, $detail, $done])
                                <div class="flex items-center gap-3 rounded-[16px] bg-primary-deep/45 px-4 py-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full {{ $done ? 'bg-lime text-on-lime-strong' : 'bg-white/10 text-on-dark' }}">
                                        @if ($done)
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                                        @else
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/></svg>
                                        @endif
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-white">{{ $title }}</p>
                                        <p class="truncate text-xs text-on-dark/80">{{ $day }} · {{ $detail }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <p class="mt-4 text-[11px] leading-relaxed text-on-dark/80">
                            Ilustrasi tampilan rencana. Isi sesi sesungguhnya disusun dari target dan asesmenmu.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- ============ CARA KERJA ============ --}}
        <section id="cara-kerja" class="anchor-offset border-b border-line bg-white">
            <div class="mx-auto max-w-6xl px-5 py-16 sm:px-6 sm:py-20">
                <div class="max-w-2xl">
                    <p class="label-caps text-primary">Cara kerja</p>
                    <h2 class="mt-3 text-3xl font-bold leading-tight text-ink sm:text-4xl">
                        Lima langkah dari target sampai perkembangan
                    </h2>
                    <p class="mt-4 text-base leading-relaxed text-body">
                        Veloa menuntunmu melewati urutan yang sama setiap kali target berubah, sehingga
                        rencana latihan selalu berangkat dari kondisi nyata, bukan tebakan.
                    </p>
                </div>

                <ol class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-5 lg:gap-3">
                    @foreach ([
                        ['01', 'Tentukan target', 'Pilih jenis olahraga, jarak, tanggal perlombaan, dan target waktu yang ingin kamu kejar.'],
                        ['02', 'Pahami kemampuan awal', 'Isi asesmen singkat tentang pengalaman, riwayat latihan, dan waktu yang tersedia.'],
                        ['03', 'Ikuti rencana latihan', 'Dapatkan rencana bertahap per fase dan minggu, lengkap dengan tujuan dan intensitas tiap sesi.'],
                        ['04', 'Catat aktivitas', 'Simpan jarak, durasi, dan tingkat usaha setiap sesi yang sudah kamu jalani.'],
                        ['05', 'Pantau perkembangan', 'Tinjau kesesuaian rencana dan realisasi, lalu lihat usulan penyesuaian untuk periode berikutnya.'],
                    ] as [$number, $title, $description])
                        <li class="group relative rounded-[16px] border border-line bg-surface p-5 transition hover:border-primary-200 hover:shadow-card">
                            <span class="numeric font-heading text-2xl font-bold text-primary transition group-hover:text-primary-deep">{{ $number }}</span>
                            <h3 class="mt-2 text-base font-semibold text-ink">{{ $title }}</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-body">{{ $description }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- ============ FITUR ============ --}}
        <section id="fitur" class="anchor-offset bg-surface">
            <div class="mx-auto max-w-6xl px-5 py-16 sm:px-6 sm:py-20">
                <div class="max-w-2xl">
                    <p class="label-caps text-primary">Fitur</p>
                    <h2 class="mt-3 text-3xl font-bold leading-tight text-ink sm:text-4xl">
                        Lima fitur utama Veloa
                    </h2>
                    <p class="mt-4 text-base leading-relaxed text-body">
                        Setiap fitur menjawab satu pertanyaan latihan. Bersama-sama, kelimanya membentuk
                        siklus perencanaan dan evaluasi yang berulang.
                    </p>
                </div>

                <div class="mt-10 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @php
                        $features = [
                            ['Veloa Goal', 'Target Saya', 'Tetapkan dan ubah target latihan berdasarkan jarak, tanggal perlombaan, dan target waktu, lalu lihat ringkasan serta hitung mundur menuju lomba.', 'M4 19V5m0 14h16M8 15V9m4 6V7m4 8v-4'],
                            ['Veloa Gap', 'Jarak ke Target', 'Bandingkan kemampuan saat ini dengan target yang dipilih, lihat estimasi kecukupan waktu persiapan dan penilaian kewajaran target.', 'M4 6h9m-9 6h13m-13 6h7'],
                            ['Veloa Journey', 'Perjalanan Latihan', 'Ikuti rencana latihan per fase dan minggu, buka kalender sesi, serta lihat detail tujuan, durasi, dan panduan intensitas.', 'M4 17l5-5 3 3 7-7m0 0h-4m4 0v4'],
                            ['Veloa Today', 'Latihan Hari Ini', 'Ketahui sesi yang dijadwalkan hari ini beserta tips, instruksi pemanasan, latihan inti, dan pendinginan.', 'M12 7v5l3 2m0-9a9 9 0 1 0 0 18 9 9 0 0 0 0-18'],
                            ['Veloa Log', 'Catat Aktivitas', 'Catat aktivitas lari secara manual maupun lewat perekaman: jarak, durasi, dan RPE untuk setiap sesi.', 'M12 5v14m-7-7h14'],
                        ];
                    @endphp

                    @foreach ($features as $index => [$name, $label, $description, $icon])
                        <article class="flex flex-col rounded-[16px] border border-line bg-white p-6 transition hover:-translate-y-0.5 hover:shadow-raised">
                            <div class="flex items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-[12px] bg-tint text-primary">
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="{{ $icon }}" />
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="text-base font-semibold text-ink">{{ $name }}</h3>
                                    <p class="text-xs font-medium text-muted">{{ $label }}</p>
                                </div>
                            </div>
                            <p class="mt-4 text-sm leading-relaxed text-body">{{ $description }}</p>
                        </article>
                    @endforeach

                    {{-- Sel kelima diisi kartu penutup agar grid tidak berlubang --}}
                    <article class="flex flex-col justify-between rounded-[16px] bg-primary-deep p-6 text-white">
                        <div>
                            <p class="label-caps text-lime">Satu alur</p>
                            <h3 class="mt-2 font-heading text-xl font-bold leading-snug">
                                Kelima fitur bekerja bersama, bukan terpisah.
                            </h3>
                            <p class="mt-3 text-sm leading-relaxed text-on-dark">
                                Target yang kamu tetapkan menjadi dasar rencana, rencana menjadi dasar sesi
                                harian, dan catatan aktivitas menjadi bahan tinjauan mingguan.
                            </p>
                        </div>
                        <a href="{{ route('register') }}" class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-lime hover:gap-3 transition-all">
                            Mulai atur targetmu
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m0 0-6-6m6 6-6 6"/></svg>
                        </a>
                    </article>
                </div>
            </div>
        </section>

        {{-- ============ TENTANG ============ --}}
        <section id="tentang" class="anchor-offset border-y border-line bg-white">
            <div class="mx-auto grid max-w-6xl gap-10 px-5 py-16 sm:px-6 sm:py-20 lg:grid-cols-2 lg:gap-16">
                <div>
                    <p class="label-caps text-primary">Tentang Veloa</p>
                    <h2 class="mt-3 text-3xl font-bold leading-tight text-ink sm:text-4xl">
                        Dibuat untuk yang berlatih mandiri
                    </h2>
                </div>

                <div class="space-y-4 text-base leading-relaxed text-body">
                    <p>
                        Veloa adalah sistem digital self-coaching untuk perencanaan dan pemantauan latihan
                        olahraga endurance. Veloa membantu atlet amatir merencanakan, mencatat, dan memantau
                        latihan secara mandiri tanpa harus selalu bergantung pada pelatih personal.
                    </p>
                    <p>
                        Seluruh alur disusun dalam Bahasa Indonesia dan menyesuaikan ukuran layar perangkat
                        yang kamu gunakan, dari komputer, tablet, sampai smartphone.
                    </p>
                    <p class="rounded-[16px] border border-line bg-surface p-4 text-sm leading-relaxed text-muted">
                        <strong class="font-semibold text-ink">Catatan penting.</strong>
                        Veloa membantu perencanaan dan pemantauan latihan. Veloa tidak memberikan diagnosis,
                        tidak menggantikan pemeriksaan medis, dan tidak menjamin hasil atau waktu finis tertentu.
                    </p>
                </div>
            </div>
        </section>

        {{-- ============ CTA ============ --}}
        <section class="bg-surface">
            <div class="mx-auto max-w-6xl px-5 py-16 sm:px-6 sm:py-20">
                <div class="relative isolate overflow-hidden rounded-[24px] bg-primary-deep px-6 py-12 text-white sm:px-12 sm:py-16">
                    <div class="absolute -right-16 -top-16 -z-10 size-64 rounded-full bg-primary-bright/30 blur-3xl" aria-hidden="true"></div>
                    <div class="absolute -bottom-24 -left-10 -z-10 size-64 rounded-full bg-lime/20 blur-3xl" aria-hidden="true"></div>

                    <div class="max-w-2xl">
                        <h2 class="text-3xl font-bold leading-tight sm:text-4xl">
                            Siap mulai dari kemampuanmu hari ini?
                        </h2>
                        <p class="mt-4 text-base leading-relaxed text-on-dark">
                            Buat akun, isi asesmen singkat, lalu tentukan target pertamamu.
                            Langkah awalnya hanya butuh beberapa menit.
                        </p>
                    </div>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        @auth
                            <x-button href="{{ route('dashboard') }}" variant="lime" size="lg">Buka Dashboard</x-button>
                        @else
                            <x-button href="{{ route('register') }}" variant="lime" size="lg">Buat akun sekarang</x-button>
                            <x-button href="{{ route('login') }}" variant="glass" size="lg">Masuk</x-button>
                        @endauth
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- ============ FOOTER ============ --}}
    <footer class="border-t border-line bg-white">
        <div class="mx-auto max-w-6xl px-5 py-12 sm:px-6">
            <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
                <div class="lg:col-span-2">
                    <x-brand-logo :href="route('landing')" size="md" />
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-body">
                        Sistem digital self-coaching untuk perencanaan dan pemantauan latihan olahraga
                        endurance.
                    </p>
                </div>

                <div>
                    <h2 class="text-sm font-semibold text-ink">Navigasi</h2>
                    <ul class="mt-3 space-y-2 text-sm text-body">
                        <li><a href="{{ route('landing') }}#beranda" class="hover:text-primary">Beranda</a></li>
                        <li><a href="{{ route('landing') }}#cara-kerja" class="hover:text-primary">Cara Kerja</a></li>
                        <li><a href="{{ route('landing') }}#fitur" class="hover:text-primary">Fitur</a></li>
                        <li><a href="{{ route('landing') }}#tentang" class="hover:text-primary">Tentang Veloa</a></li>
                    </ul>
                </div>

                <div>
                    <h2 class="text-sm font-semibold text-ink">Akun</h2>
                    <ul class="mt-3 space-y-2 text-sm text-body">
                        <li><a href="{{ route('login') }}" class="hover:text-primary">Masuk</a></li>
                        <li><a href="{{ route('register') }}" class="hover:text-primary">Daftar</a></li>
                    </ul>

                    <p class="mt-6 text-xs leading-relaxed text-muted">
                        Ketentuan Layanan dan Kebijakan Privasi belum tersedia pada versi ini.
                    </p>
                </div>
            </div>

            <div class="mt-10 flex flex-col gap-2 border-t border-line pt-6 text-xs text-muted sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ date('Y') }} Veloa. Seluruh hak cipta dilindungi.</p>
                <p>Veloa bukan pengganti pemeriksaan medis.</p>
            </div>
        </div>
    </footer>
</x-layouts.app>
