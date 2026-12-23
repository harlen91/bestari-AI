<x-guest-layout>
    <x-slot:title>Verifikasi Email | Bestari.ai</x-slot:title>
    <x-slot:robots>noindex, nofollow</x-slot:robots>

    <div class="max-w-md mx-auto px-4 sm:px-6 py-12 lg:py-16">
        <div class="f7-card f7-card-sky p-6 sm:p-8 space-y-5">
            <div class="space-y-3">
                <div class="ml-2.5">
                    <span class="f7-ribbon">Verifikasi Email</span>
                </div>
                <h1 class="text-2xl font-extrabold text-[var(--f7-ink)]">Verifikasi Alamat Email</h1>
                <p class="text-sm font-medium text-[var(--f7-muted)] leading-relaxed">
                    Kami telah mengirim tautan verifikasi ke <strong class="text-[var(--f7-ink)]">{{ auth()->user()->email }}</strong>. Silakan buka tautan tersebut sebelum mengakses ruang kerja telaah.
                </p>
            </div>

            @if (session('status'))
                <div class="p-3.5 rounded-2xl border-2 border-[var(--f7-teal)] bg-[var(--f7-primary-bg)] text-sm font-semibold text-[var(--f7-ink)]" role="status">
                    {{ session('status') }}
                </div>
            @endif

            <div class="flex flex-col gap-3">
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="f7-btn-gold w-full min-h-12 px-5 text-sm">
                        Kirim Ulang Tautan Verifikasi
                    </button>
                </form>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="f7-btn-teal w-full min-h-11 px-5 text-xs">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-guest-layout>
