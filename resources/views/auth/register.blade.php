<x-layouts.guest
    title="Daftar — Veloa"
    image="trail-mountain-runner"
    headline="Mulai dari kemampuanmu, bukan dari ekspektasi orang lain."
>
    <h1 class="font-heading text-2xl font-bold text-ink">Buat akun Veloa</h1>
    <p class="mt-1.5 text-sm leading-relaxed text-body">
        Gratis. Setelah mendaftar, kamu akan mengisi asesmen singkat tentang pengalaman,
        riwayat latihan, dan waktu yang tersedia.
    </p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4" novalidate>
        @csrf

        <div>
            <x-input-label for="name" value="Nama" required />
            <x-text-input
                id="name"
                name="name"
                type="text"
                class="mt-1.5"
                :value="old('name')"
                autocomplete="name"
                maxlength="100"
                placeholder="Nama lengkap atau nama panggilan"
                required
                autofocus
                :invalid="$errors->has('name')"
                aria-describedby="name-error"
            />
            <x-input-error id="name-error" :messages="$errors->get('name')" class="mt-1.5" />
        </div>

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
                maxlength="150"
                placeholder="nama@email.com"
                required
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
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter"
                    required
                    :invalid="$errors->has('password')"
                    aria-describedby="password-error password-hint"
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
            <p id="password-hint" class="mt-1.5 text-xs text-muted">Minimal 8 karakter.</p>
            <x-input-error id="password-error" :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Konfirmasi kata sandi" required />
            <x-text-input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                class="mt-1.5"
                autocomplete="new-password"
                placeholder="Ulangi kata sandi"
                required
                :invalid="$errors->has('password_confirmation')"
            />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5" />
        </div>

        <x-button type="submit" variant="primary" size="md" class="w-full">Daftar</x-button>
    </form>

    <p class="mt-6 border-t border-line pt-5 text-center text-sm text-body">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-primary hover:text-primary-deep">Masuk</a>
    </p>
</x-layouts.guest>
