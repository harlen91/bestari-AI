<x-guest-layout>
    <x-slot:title>Masuk | Bestari.ai</x-slot:title>
    <x-slot:description>Masuk ke ruang kerja telaah forensik naskah ilmiah Bestari.ai untuk mitra bestari dan editor jurnal OJS.</x-slot:description>

    <div class="max-w-md mx-auto px-4 sm:px-6 py-12 lg:py-16">
        <div class="f7-card f7-card-teal p-6 sm:p-8 space-y-5">
            <div class="space-y-3">
                <div class="ml-2.5">
                    <span class="f7-ribbon">Masuk Akun</span>
                </div>
                <h1 class="text-3xl font-extrabold text-[var(--f7-ink)]">Masuk ke Bestari.ai</h1>
                <p class="text-sm font-medium text-[var(--f7-muted)]">Gunakan email dan kata sandi akun reviewer atau administrator Anda.</p>
            </div>

            @if (session('status'))
                <div class="p-3.5 rounded-2xl border-2 border-[var(--f7-teal)] bg-[var(--f7-primary-bg)] text-sm font-semibold text-[var(--f7-ink)]" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-3.5 rounded-2xl border-2 border-[var(--f7-coral)] bg-[#FFE8E1] dark:bg-[#EF6C4A]/20 text-sm font-semibold text-[var(--f7-coral-ink)]" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Alamat Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        required
                        autofocus
                        autocomplete="email"
                        value="{{ old('email') }}"
                        class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold"
                    >
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label for="password" class="block text-sm font-extrabold text-[var(--f7-ink)]">Kata Sandi</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-bold text-[var(--f7-teal-ink)] hover:underline">
                            Lupa kata sandi?
                        </a>
                    </div>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold"
                    >
                </div>

                <label for="remember" class="flex items-center gap-2.5 text-sm font-semibold text-[var(--f7-muted)]">
                    <input id="remember" name="remember" type="checkbox" class="w-4 h-4 rounded border-2 border-[var(--f7-teal)]">
                    <span>Ingat sesi di perangkat ini</span>
                </label>

                <button type="submit" class="f7-btn-gold w-full min-h-12 px-5 text-sm">
                    Masuk ke Workbench
                </button>
            </form>

            <p class="pt-5 border-t-2 border-dashed border-[var(--f7-dashed)] text-sm font-medium text-[var(--f7-muted)] text-center">
                Belum memiliki akun reviewer?
                <a href="{{ route('register') }}" class="font-extrabold text-[var(--f7-teal-ink)] hover:underline">Daftar sekarang</a>
            </p>
        </div>
    </div>
</x-guest-layout>
