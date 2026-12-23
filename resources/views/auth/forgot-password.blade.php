<x-guest-layout>
    <x-slot:title>Lupa Kata Sandi | Bestari.ai</x-slot:title>
    <x-slot:robots>noindex, nofollow</x-slot:robots>

    <div class="max-w-md mx-auto px-4 sm:px-6 py-12 lg:py-16">
        <div class="f7-card f7-card-teal p-6 sm:p-8 space-y-5">
            <div class="space-y-3">
                <div class="ml-2.5">
                    <span class="f7-ribbon">Pemulihan Akun</span>
                </div>
                <h1 class="text-2xl font-extrabold text-[var(--f7-ink)]">Atur Ulang Kata Sandi</h1>
                <p class="text-sm font-medium text-[var(--f7-muted)]">Masukkan email terdaftar untuk menerima tautan pemulihan kata sandi.</p>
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

            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Alamat Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        required
                        autofocus
                        value="{{ old('email') }}"
                        class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold"
                    >
                </div>

                <button type="submit" class="f7-btn-gold w-full min-h-12 px-5 text-sm">
                    Kirim Tautan Pemulihan
                </button>
            </form>

            <p class="pt-4 border-t-2 border-dashed border-[var(--f7-dashed)] text-center text-sm font-medium">
                <a href="{{ route('login') }}" class="text-[var(--f7-teal-ink)] font-extrabold hover:underline">Kembali ke halaman masuk</a>
            </p>
        </div>
    </div>
</x-guest-layout>
