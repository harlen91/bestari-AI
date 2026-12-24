<x-guest-layout>
    <x-slot:title>Berhenti Berlangganan Email | Bestari.ai</x-slot:title>
    <x-slot:robots>noindex, nofollow</x-slot:robots>

    <div class="max-w-lg mx-auto px-4 sm:px-6 py-16">
        <div class="f7-card f7-card-teal p-6 sm:p-8 text-center space-y-4">
            <div class="flex justify-center">
                <span class="f7-ribbon">Preferensi Email</span>
            </div>
            <h1 class="text-2xl font-extrabold text-[var(--f7-ink)]">
                Berhasil Berhenti dari Email Penawaran
            </h1>
            <p class="text-sm font-medium text-[var(--f7-muted)] leading-relaxed">
                Alamat email <strong class="font-mono text-[var(--f7-ink)]">{{ $user->email }}</strong> tidak akan lagi menerima email promosi dan penawaran paket dari Bestari.ai. Email penting terkait keamanan akun, verifikasi, pembayaran, dan laporan audit Anda tetap berjalan normal.
            </p>
            <p class="text-xs font-medium text-[var(--f7-muted)]">
                Anda dapat mengaktifkan kembali preferensi ini kapan saja di halaman Pengaturan Profil.
            </p>
            <div class="pt-3 flex flex-wrap justify-center gap-2.5">
                <a href="{{ url('/') }}" class="f7-btn-teal min-h-11 px-5 text-xs">Ke Beranda</a>
                <a href="{{ route('profile.settings') }}" class="f7-btn-gold min-h-11 px-5 text-xs">Pengaturan Profil</a>
            </div>
        </div>
    </div>
</x-guest-layout>
