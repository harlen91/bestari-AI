<x-guest-layout>
    <x-slot:title>Kata Sandi Baru | Bestari.ai</x-slot:title>
    <x-slot:robots>noindex, nofollow</x-slot:robots>

    <div class="max-w-md mx-auto px-4 sm:px-6 py-12 lg:py-16">
        <div class="f7-card f7-card-teal p-6 sm:p-8 space-y-5">
            <div class="space-y-3">
                <div class="ml-2.5">
                    <span class="f7-ribbon">Kata Sandi Baru</span>
                </div>
                <h1 class="text-2xl font-extrabold text-[var(--f7-ink)]">Tetapkan Kata Sandi Baru</h1>
                <p class="text-sm font-medium text-[var(--f7-muted)]">Konfirmasi alamat email akun terdaftar Anda lalu masukkan kata sandi baru.</p>
            </div>

            @if ($errors->any())
                <div class="p-3.5 rounded-2xl border-2 border-[var(--f7-coral)] bg-[#FFE8E1] dark:bg-[#EF6C4A]/20 text-sm font-semibold text-[var(--f7-coral-ink)]" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Alamat Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        required
                        autocomplete="email"
                        placeholder="nama@kampus.ac.id"
                        value="{{ old('email', $email) }}"
                        class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold"
                    >
                </div>

                <div>
                    <label for="password" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Kata Sandi Baru</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold"
                    >
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Konfirmasi Kata Sandi Baru</label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold"
                    >
                </div>

                <button type="submit" class="f7-btn-gold w-full min-h-12 px-5 text-sm">
                    Simpan Kata Sandi Baru
                </button>
            </form>
        </div>
    </div>
</x-guest-layout>
