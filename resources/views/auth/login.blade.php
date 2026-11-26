<x-guest-layout>
    <div class="mb-5">
        <h1 class="text-lg font-bold text-slate-900">Masuk ke Akun</h1>
        <p class="text-xs text-slate-500 mt-0.5">Gunakan email, username, atau nomor WhatsApp yang terdaftar.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <!-- Email / Username / WhatsApp -->
        <div>
            <x-input-label for="email" value="Email / Username / No. WhatsApp" />
            <x-text-input id="email" class="block mt-1 w-full" type="text" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="email, username, atau 0812xxxxxxxx" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Kata Sandi" />
                @if (Route::has('password.request'))
                    <a class="text-xs text-emerald-700 hover:underline" href="{{ route('password.request') }}">
                        Lupa kata sandi?
                    </a>
                @endif
            </div>

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div>
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500" name="remember">
                <span class="ms-2 text-sm text-slate-600">Ingat saya</span>
            </label>
        </div>

        <x-primary-button class="w-full justify-center py-2.5">
            Masuk
        </x-primary-button>

        <p class="text-center text-xs text-slate-600 pt-2 border-t border-slate-100">
            Belum punya akun penyewa?
            <a class="font-semibold text-emerald-700 hover:underline" href="{{ route('register') }}">Daftar di sini</a>
        </p>
    </form>
</x-guest-layout>
