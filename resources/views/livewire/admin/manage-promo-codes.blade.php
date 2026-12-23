<div class="space-y-6">
    {{-- Flip7 Teal Gradient Header Banner --}}
    <header class="rounded-3xl bg-gradient-to-r from-[#177873] via-[#1E8C86] to-[#2BA8A2] p-5 sm:p-7 text-white f7-shadow-teal relative overflow-hidden">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative z-10">
            <div class="space-y-2">
                <div class="ml-2.5">
                    <span class="f7-ribbon">Monetisasi</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-wide text-white leading-tight">
                    Kode Promo &amp; Voucher
                </h1>
                <p class="text-sm font-medium text-white/90 max-w-xl">
                    Kelola diskon persen, potongan nominal, atau bonus kredit untuk workshop OJS dan mitra kampus.
                </p>
            </div>
            <button type="button" wire:click="openCreate" class="f7-btn-gold min-h-11 px-5 text-xs whitespace-nowrap shrink-0">
                + Tambah Kode Promo
            </button>
        </div>
    </header>

    @if ($feedbackMessage)
        <div class="f7-card f7-card-teal p-4 flex items-center justify-between gap-3 text-sm font-semibold text-[var(--f7-ink)]" role="status">
            <span>{{ $feedbackMessage }}</span>
            <button type="button" wire:click="$set('feedbackMessage', '')" class="f7-btn-teal min-h-9 px-3 text-xs shrink-0">Tutup</button>
        </div>
    @endif

    <section class="f7-card f7-card-teal p-5 sm:p-6 space-y-4">
        <div class="f7-section-title flex flex-col sm:flex-row gap-3 sm:items-center justify-between">
            <h2 class="text-lg font-extrabold">Daftar Kode Promo</h2>
            <div class="flex flex-col sm:flex-row gap-2.5 sm:items-center w-full sm:w-auto">
                <div class="flex-1 sm:w-64">
                    <label for="promo-search" class="sr-only">Cari kode atau deskripsi promo</label>
                    <input
                        id="promo-search"
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari kode promo..."
                        class="f7-input w-full min-h-10 px-3.5 text-sm font-medium"
                    >
                </div>
                <div>
                    <label for="promo-type-filter" class="sr-only">Filter tipe promo</label>
                    <select id="promo-type-filter" wire:model.live="typeFilter" class="f7-input min-h-10 px-3 text-sm font-semibold">
                        <option value="all">Semua Tipe</option>
                        <option value="percent_discount">Diskon Persen</option>
                        <option value="fixed_discount">Diskon Nominal</option>
                        <option value="bonus_credits">Bonus Kredit</option>
                    </select>
                </div>
            </div>
        </div>

        @if ($promos->isEmpty())
            <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-dashed border-[var(--f7-dashed)] p-10 text-center">
                <p class="text-base font-extrabold text-[var(--f7-ink)]">Belum ada kode promo</p>
                <p class="mt-1.5 text-sm font-medium text-[var(--f7-muted)] max-w-md mx-auto">
                    Klik Tambah Kode Promo untuk membuat voucher diskon atau bonus kredit baru.
                </p>
            </div>
        @else
            <div class="overflow-x-auto rounded-2xl border-2 border-[var(--f7-border)]">
                <table class="w-full text-left border-collapse min-w-[700px] text-sm">
                    <thead>
                        <tr class="bg-[var(--f7-cream)] border-b-2 border-[var(--f7-border)] text-[11px] font-extrabold uppercase tracking-wide text-[var(--f7-ink)]">
                            <th class="py-3 px-4">Kode</th>
                            <th class="py-3 px-4">Tipe &amp; Nilai</th>
                            <th class="py-3 px-4">Kuota Pakai</th>
                            <th class="py-3 px-4">Berlaku Hingga</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--f7-border)]">
                        @foreach ($promos as $promo)
                            <tr class="hover:bg-[var(--f7-primary-bg)]/60 transition-colors">
                                <td class="py-3 px-4">
                                    <span class="font-mono text-xs font-extrabold text-[var(--f7-ink)]">{{ $promo->code }}</span>
                                    @if ($promo->description)
                                        <div class="text-xs text-[var(--f7-muted)] mt-0.5">{{ $promo->description }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full bg-[var(--f7-cream)] border border-[var(--f7-border)] text-[11px] font-extrabold text-[var(--f7-teal-ink)] whitespace-nowrap">
                                        {{ $promo->formattedValue() }}
                                    </span>
                                    <div class="text-[11px] text-[var(--f7-muted)] mt-0.5">{{ $promo->typeLabel() }}</div>
                                </td>
                                <td class="py-3 px-4 font-mono text-xs text-[var(--f7-ink)]">
                                    <strong>{{ $promo->used_count }}</strong> / {{ $promo->max_uses ?? 'Tak terbatas' }}
                                    <div class="text-[11px] font-sans text-[var(--f7-muted)]">Maks {{ $promo->max_uses_per_user }}/akun</div>
                                </td>
                                <td class="py-3 px-4 font-mono text-xs text-[var(--f7-muted)] whitespace-nowrap">
                                    {{ $promo->expires_at ? $promo->expires_at->format('d M Y') : 'Tanpa batas' }}
                                </td>
                                <td class="py-3 px-4">
                                    @if (! $promo->is_active)
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full border-2 border-[var(--f7-coral)] bg-[#FFE8E1] text-[var(--f7-coral-ink)] text-[11px] font-extrabold whitespace-nowrap dark:bg-[#EF6C4A]/20">Nonaktif</span>
                                    @elseif ($promo->isExpired())
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full border-2 border-[#E6B800] bg-[#FFE47A]/50 text-[#2C3E50] text-[11px] font-extrabold whitespace-nowrap dark:bg-[#FFD23F]/20 dark:text-[#FFE47A]">Kedaluwarsa</span>
                                    @elseif ($promo->isExhausted())
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full border-2 border-[#E6B800] bg-[#FFE47A]/50 text-[#2C3E50] text-[11px] font-extrabold whitespace-nowrap dark:bg-[#FFD23F]/20 dark:text-[#FFE47A]">Habis</span>
                                    @else
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full border-2 border-[var(--f7-success)] bg-[var(--f7-primary-bg)] text-[var(--f7-success-ink)] text-[11px] font-extrabold whitespace-nowrap">Aktif</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" wire:click="openEdit({{ $promo->id }})" class="f7-btn-teal min-h-9 px-3 text-xs whitespace-nowrap">
                                            Edit
                                        </button>
                                        <button type="button" wire:click="toggleActive({{ $promo->id }})" class="f7-bounce min-h-9 px-3 rounded-full bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] text-xs font-bold text-[var(--f7-ink)] hover:border-[var(--f7-coral)] whitespace-nowrap">
                                            {{ $promo->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($promos->hasPages())
            <div class="pt-2">
                {{ $promos->links() }}
            </div>
        @endif
    </section>

    @if ($showModal)
        <div
            class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-labelledby="promo-modal-title"
            @keydown.escape.window="$wire.closeModal()"
        >
            <div class="f7-card f7-card-gold max-w-xl w-full p-6 space-y-5">
                <div class="flex items-start justify-between gap-4">
                    <h2 id="promo-modal-title" class="text-xl font-extrabold text-[var(--f7-ink)]">
                        {{ $editingId ? 'Edit Kode Promo' : 'Tambah Kode Promo Baru' }}
                    </h2>
                    <button type="button" wire:click="closeModal" class="f7-btn-teal min-h-9 px-3 text-xs">Tutup</button>
                </div>

                <form wire:submit="save" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="promo-code" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Kode Promo</label>
                            <input
                                id="promo-code"
                                type="text"
                                wire:model="code"
                                placeholder="Contoh: OJS2026"
                                class="f7-input w-full min-h-11 px-3.5 text-sm font-mono uppercase font-bold"
                            >
                            @error('code') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="promo-type" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Tipe Promo</label>
                            <select id="promo-type" wire:model.live="type" class="f7-input w-full min-h-11 px-3 text-sm font-semibold">
                                <option value="percent_discount">Diskon Persen (%)</option>
                                <option value="fixed_discount">Diskon Nominal (Rp)</option>
                                <option value="bonus_credits">Bonus Kredit (+naskah)</option>
                            </select>
                            @error('type') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="promo-description" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Deskripsi Singkat (Opsional)</label>
                        <input
                            id="promo-description"
                            type="text"
                            wire:model="description"
                            placeholder="Contoh: Voucher peserta Workshop OJS Nasional"
                            class="f7-input w-full min-h-11 px-3.5 text-sm"
                        >
                        @error('description') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="promo-value" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">
                                {{ $type === 'percent_discount' ? 'Persentase (%)' : ($type === 'fixed_discount' ? 'Nominal (Rp)' : 'Bonus Kredit') }}
                            </label>
                            <input
                                id="promo-value"
                                type="number"
                                wire:model="value"
                                class="f7-input w-full min-h-11 px-3 text-sm font-mono font-bold"
                            >
                            @error('value') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="promo-max-uses" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Kuota Total</label>
                            <input
                                id="promo-max-uses"
                                type="number"
                                wire:model="max_uses"
                                placeholder="Kosong = bebas"
                                class="f7-input w-full min-h-11 px-3 text-sm font-mono"
                            >
                            @error('max_uses') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="promo-per-user" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Maks / Akun</label>
                            <input
                                id="promo-per-user"
                                type="number"
                                wire:model="max_uses_per_user"
                                min="1"
                                max="20"
                                class="f7-input w-full min-h-11 px-3 text-sm font-mono font-bold"
                            >
                            @error('max_uses_per_user') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                        <div>
                            <label for="promo-expires" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Kedaluwarsa (Opsional)</label>
                            <input
                                id="promo-expires"
                                type="date"
                                wire:model="expires_at"
                                class="f7-input w-full min-h-11 px-3 text-sm font-mono"
                            >
                            @error('expires_at') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                        </div>

                        <label class="inline-flex items-center gap-2.5 min-h-11 text-sm font-bold text-[var(--f7-ink)]">
                            <input type="checkbox" wire:model="is_active" class="w-4 h-4 rounded border-2 border-[var(--f7-teal)]">
                            <span>Aktifkan kode promo</span>
                        </label>
                    </div>

                    <div class="pt-4 border-t-2 border-dashed border-[var(--f7-dashed)] flex justify-end gap-2.5">
                        <button type="button" wire:click="closeModal" class="f7-btn-teal min-h-11 px-4 text-xs">Batal</button>
                        <button type="submit" class="f7-btn-gold min-h-11 px-6 text-xs">Simpan Promo</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
