<div class="max-w-4xl mx-auto space-y-6">
    {{-- Flip7 Teal Gradient Header Banner --}}
    <header class="rounded-3xl bg-gradient-to-r from-[#177873] via-[#1E8C86] to-[#2BA8A2] p-5 sm:p-7 text-white f7-shadow-teal">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-2">
                <div class="ml-2.5">
                    <span class="f7-ribbon">Pengaturan Akun</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-wide text-white leading-tight">
                    Profil &amp; Preferensi Reviewer
                </h1>
                <p class="text-sm font-medium text-white/90">
                    Kelola identitas institusi untuk laporan DOCX, bahasa default, jadwal Zero-Retention, dan keamanan kata sandi.
                </p>
            </div>

            <div class="flex items-center gap-3 rounded-2xl bg-black/25 border-2 border-white/25 px-4 py-3 shrink-0">
                <span
                    class="w-10 h-10 rounded-full text-white text-sm font-extrabold inline-flex items-center justify-center shrink-0 border-2 border-[#FFD23F]"
                    style="background-color: {{ $user->avatarColor() }}"
                    aria-hidden="true"
                >
                    {{ $user->initials() }}
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-extrabold text-white truncate max-w-[180px]">{{ $user->name }}</p>
                    <p class="text-[11px] font-mono text-white/80 truncate max-w-[180px]">{{ $user->email }}</p>
                </div>
            </div>
        </div>
    </header>

    <section class="f7-card f7-card-teal p-6 space-y-5">
        <div class="f7-section-title">
            <h2 class="text-lg font-extrabold">Identitas &amp; Preferensi Telaah</h2>
        </div>

        @if ($profileMessage)
            <div class="rounded-2xl bg-[var(--f7-primary-bg)] border-2 border-[var(--f7-teal)] p-3.5 text-sm font-semibold text-[var(--f7-ink)]" role="status">
                {{ $profileMessage }}
            </div>
        @endif

        <form wire:submit="saveProfile" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="profile-name" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Nama Lengkap &amp; Gelar</label>
                    <input id="profile-name" type="text" wire:model="name" class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold">
                    @error('name') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="profile-institution" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Afiliasi / Institusi (Opsional)</label>
                    <input id="profile-institution" type="text" wire:model="institution" placeholder="Contoh: Universitas Indonesia" class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold">
                    @error('institution') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="profile-language" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Bahasa Laporan Default</label>
                    <select id="profile-language" wire:model="preferred_language" class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold">
                        <option value="id">Bahasa Indonesia</option>
                        <option value="en">English</option>
                    </select>
                </div>

                <div>
                    <label for="profile-retention" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Jadwal Default Zero-Retention</label>
                    <select id="profile-retention" wire:model="default_retention_hours" class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold">
                        <option value="24">Hapus otomatis setelah 24 jam</option>
                        <option value="168">Hapus otomatis setelah 7 hari</option>
                        <option value="720">Hapus otomatis setelah 30 hari</option>
                    </select>
                </div>
            </div>

            <label for="profile-notify" class="flex items-center gap-3 rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-3.5 text-sm font-semibold text-[var(--f7-ink)]">
                <input id="profile-notify" type="checkbox" wire:model="notify_on_review_completed" class="w-4 h-4 rounded border-2 border-[var(--f7-teal)]">
                <span>Kirim notifikasi email saat audit forensik selesai diproses</span>
            </label>

            <label for="profile-marketing" class="flex items-center gap-3 rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-3.5 text-sm font-semibold text-[var(--f7-ink)]">
                <input id="profile-marketing" type="checkbox" wire:model="allow_marketing_emails" class="w-4 h-4 rounded border-2 border-[var(--f7-teal)]">
                <span>Terima email informasi promo dan penawaran paket berlangganan</span>
            </label>

            <div class="pt-2 flex justify-end">
                <button type="submit" wire:loading.attr="disabled" wire:target="saveProfile" class="f7-btn-gold min-h-11 px-6 text-xs">
                    <span wire:loading.remove wire:target="saveProfile">Simpan Profil &amp; Preferensi</span>
                    <span wire:loading wire:target="saveProfile">Menyimpan...</span>
                </button>
            </div>
        </form>
    </section>

    <section class="f7-card f7-card-gold p-6 space-y-5">
        <div class="f7-section-title">
            <h2 class="text-lg font-extrabold">Keamanan Kata Sandi</h2>
        </div>

        @if ($passwordMessage)
            <div class="rounded-2xl bg-[var(--f7-primary-bg)] border-2 border-[var(--f7-teal)] p-3.5 text-sm font-semibold text-[var(--f7-ink)]" role="status">
                {{ $passwordMessage }}
            </div>
        @endif

        <form wire:submit="updatePassword" class="space-y-4">
            <div>
                <label for="current-password" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Kata Sandi Saat Ini</label>
                <input id="current-password" type="password" wire:model="current_password" autocomplete="current-password" class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold">
                @error('current_password') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="new-password" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Kata Sandi Baru</label>
                    <input id="new-password" type="password" wire:model="password" autocomplete="new-password" class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold">
                    @error('password') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="new-password-confirmation" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Konfirmasi Kata Sandi Baru</label>
                    <input id="new-password-confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold">
                </div>
            </div>

            <div class="pt-2 flex justify-end">
                <button type="submit" wire:loading.attr="disabled" wire:target="updatePassword" class="f7-btn-teal min-h-11 px-6 text-xs">
                    <span wire:loading.remove wire:target="updatePassword">Perbarui Kata Sandi</span>
                    <span wire:loading wire:target="updatePassword">Memperbarui...</span>
                </button>
            </div>
        </form>
    </section>
</div>
