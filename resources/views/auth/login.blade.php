<x-layouts.guest
    title="Masuk — Veloa"
    image="trail-lake-runner"
    headline="Lanjutkan perjalanan latihanmu."
>
    <h1 class="font-heading text-2xl font-bold text-ink">Masuk ke Veloa</h1>
    <p class="mt-1.5 text-sm leading-relaxed text-body">
        Gunakan email dan kata sandi yang kamu daftarkan untuk melanjutkan latihan.
    </p>

    @if (session('status'))
        <div class="mt-4 rounded-[12px] border border-lime-deep/20 bg-lime/15 px-4 py-3 text-sm text-lime-deep" role="status">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4" novalidate>
        @csrf

        <div>
            <x-input-label for="email" value="Email" required />
            <x-text-input
                id="email"
                name="email"
                type="email"
                class="mt-1.5"
                :value="old('email')"
                autocomplete="username"
                inputmode="email"
                placeholder="nama@email.com"
                required
                autofocus
                :invalid="$errors->has('email')"
                aria-describedby="email-error"
            />
            <x-input-error id="email-error" :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password" value="Kata sandi" required />
            <div class="relative mt-1.5">
                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="pr-24"
                    autocomplete="current-password"
                    placeholder="Masukkan kata sandi"
                    required
                    :invalid="$errors->has('password')"
                    aria-describedby="password-error"
                />
                <button
                    type="button"
                    data-password-toggle="password"
                    aria-pressed="false"
                    aria-label="Tampilkan kata sandi"
                    class="absolute inset-y-0 right-0 rounded-r-[12px] px-3 text-xs font-semibold text-primary hover:text-primary-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                >
                    <span data-password-label>Tampilkan</span>
                </button>
            </div>
            <x-input-error id="password-error" :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        {{-- Opsi "Ingat saya" didukung LoginRequest::authenticate() dan kolom remember_token. --}}
        {{-- Tautan lupa kata sandi tidak ditampilkan karena route reset belum tersedia. --}}
        <div class="pt-1">
            <label for="remember" class="inline-flex cursor-pointer items-center gap-2 text-sm text-body">
                <input
                    id="remember"
                    name="remember"
                    type="checkbox"
                    value="1"
                    @checked(old('remember'))
                    class="size-4 rounded border-outline text-primary focus:ring-primary"
                >
                Ingat saya
            </label>
        </div>

        <x-button type="submit" variant="primary" size="md" class="w-full">Masuk</x-button>
    </form>

    <p class="mt-6 border-t border-line pt-5 text-center text-sm text-body">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-primary hover:text-primary-deep">Daftar sekarang</a>
    </p>
</x-layouts.guest>
