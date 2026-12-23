<x-guest-layout>
    <x-slot:title>Daftar Reviewer | Bestari.ai</x-slot:title>
    <x-slot:description>Buat akun mitra bestari di Bestari.ai dan dapatkan 2 kredit uji coba untuk audit forensik naskah SINTA dan Scopus berbasis kutipan langsung.</x-slot:description>

    <div class="max-w-md mx-auto px-4 sm:px-6 py-12 lg:py-16">
        <div class="f7-card f7-card-gold p-6 sm:p-8 space-y-5">
            <div class="space-y-3">
                <div class="ml-2.5">
                    <span class="f7-ribbon">Registrasi</span>
                </div>
                <h1 class="text-3xl font-extrabold text-[var(--f7-ink)]">Registrasi Mitra Bestari</h1>
                <p class="text-sm font-medium text-[var(--f7-muted)]">Akun baru otomatis menerima 2 kredit uji coba telaah naskah.</p>
            </div>

            @if ($errors->any())
                <div class="p-3.5 rounded-2xl border-2 border-[var(--f7-coral)] bg-[#FFE8E1] dark:bg-[#EF6C4A]/20 text-sm font-semibold text-[var(--f7-coral-ink)]" role="alert">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Nama Lengkap &amp; Gelar</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        required
                        autofocus
                        autocomplete="name"
                        value="{{ old('name') }}"
                        class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold"
                    >
                </div>

                <div>
                    <label for="email" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Alamat Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        required
                        autocomplete="email"
                        value="{{ old('email') }}"
                        class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold"
                    >
                </div>

                <div>
                    <label for="preferred_language" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Bahasa Laporan Default</label>
                    <select
                        id="preferred_language"
                        name="preferred_language"
                        class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold"
                    >
                        <option value="id" @selected(old('preferred_language', 'id') === 'id')>Bahasa Indonesia</option>
                        <option value="en" @selected(old('preferred_language') === 'en')>English</option>
                    </select>
                </div>

                <div>
                    <label for="password" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Kata Sandi</label>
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
                    <label for="password_confirmation" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Konfirmasi Kata Sandi</label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold"
                    >
                </div>

                <button type="submit" class="f7-btn-gold w-full min-h-12 px-5 text-sm mt-2">
                    Buat Akun Reviewer
                </button>
            </form>

            <p class="pt-5 border-t-2 border-dashed border-[var(--f7-dashed)] text-sm font-medium text-[var(--f7-muted)] text-center">
                Sudah memiliki akun?
                <a href="{{ route('login') }}" class="font-extrabold text-[var(--f7-teal-ink)] hover:underline">Masuk di sini</a>
            </p>
        </div>
    </div>
</x-guest-layout>
