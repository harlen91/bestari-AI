<div class="space-y-6">
    {{-- Flip7 Teal Gradient Header Banner --}}
    <header class="rounded-3xl bg-gradient-to-r from-[#177873] via-[#1E8C86] to-[#2BA8A2] p-5 sm:p-7 text-white f7-shadow-teal relative overflow-hidden">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5 relative z-10">
            <div class="space-y-2.5 min-w-0">
                <div class="ml-2.5">
                    <span class="f7-ribbon">Workspace Reviewer</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-wide text-white leading-tight">
                    Riwayat Telaah Naskah
                </h1>
                <p class="text-sm font-medium text-white/90 max-w-xl">
                    Kelola sesi audit forensik, akses ruang kerja split-screen, dan hapus naskah rahasia setelah selesai.
                </p>
            </div>

            <div class="rounded-2xl bg-black/25 border-2 border-white/25 px-5 py-3.5 min-w-[200px] text-left md:text-right shrink-0">
                <p class="text-[11px] font-bold tracking-widest uppercase text-white/80">Sisa Kredit</p>
                <p class="mt-1 font-mono text-2xl sm:text-3xl font-extrabold {{ $user->review_credits <= 1 ? 'text-[#FF8A6A]' : 'text-[#FFD23F]' }} tracking-tight" style="text-shadow: 0 2px 6px rgba(0,0,0,0.28);">
                    {{ $user->review_credits }} <span class="font-sans text-sm font-bold text-white/85">naskah</span>
                </p>
            </div>
        </div>
    </header>

    {{-- Cream Status & CTA Bar --}}
    <section class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-4 f7-shadow-card flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="inline-flex items-center gap-2 rounded-full px-3.5 py-2 bg-[var(--f7-card)] border-2 border-[var(--f7-border)] font-bold">
                <span class="text-[var(--f7-muted)]">Paket Aktif:</span>
                <span class="text-[var(--f7-ink)]">{{ $user->subscriptionPlan?->name ?? 'Kuota Uji Coba' }}</span>
            </span>
            <span class="inline-flex items-center gap-2 rounded-full px-3.5 py-2 bg-[var(--f7-card)] border-2 border-[var(--f7-border)] font-bold">
                <span class="text-[var(--f7-muted)]">Masa Aktif:</span>
                <span class="text-[var(--f7-ink)]">
                    @if ($user->subscription_expires_at)
                        {{ $user->subscription_expires_at->format('d M Y') }}
                        @if ($user->subscription_expires_at->isPast())
                            <span class="text-[var(--f7-coral-ink)] font-extrabold">(Berakhir)</span>
                        @endif
                    @else
                        Permanen / Tanpa kedaluwarsa
                    @endif
                </span>
            </span>
            <a href="{{ route('dashboard.export-bkd', ['format' => 'pdf']) }}" class="f7-bounce inline-flex items-center gap-1.5 rounded-full px-3.5 py-2 bg-[var(--f7-card)] border-2 border-[var(--f7-teal)] font-extrabold text-[var(--f7-teal-ink)] hover:bg-[var(--f7-primary-bg)] whitespace-nowrap">
                Rekap BKD (PDF)
            </a>
            <a href="{{ route('dashboard.export-bkd', ['format' => 'csv']) }}" class="f7-bounce inline-flex items-center gap-1.5 rounded-full px-3.5 py-2 bg-[var(--f7-card)] border-2 border-[var(--f7-border)] font-bold text-[var(--f7-ink)] hover:border-[var(--f7-teal)] whitespace-nowrap">
                Ekspor CSV
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @if ($user->review_credits <= 1)
                <a href="{{ route('billing') }}" class="f7-btn-coral min-h-11 px-5 text-xs whitespace-nowrap">
                    Beli Kuota / Upgrade Paket
                </a>
            @else
                <a href="{{ route('billing') }}" class="f7-btn-teal min-h-11 px-4 text-xs whitespace-nowrap">
                    Kelola Kuota
                </a>
            @endif
            <a href="{{ route('reviews.create') }}" class="f7-btn-gold min-h-11 px-5 text-xs whitespace-nowrap">
                Mulai Telaah Baru
            </a>
        </div>
    </section>

    @if ($feedbackMessage)
        <div class="f7-card f7-card-teal p-4 flex items-center justify-between gap-3 text-sm font-semibold text-[var(--f7-ink)]" role="status">
            <span>{{ $feedbackMessage }}</span>
            <button type="button" wire:click="$set('feedbackMessage', '')" class="f7-btn-teal min-h-9 px-3 text-xs shrink-0">Tutup</button>
        </div>
    @endif

    <section class="f7-card f7-card-teal p-5 sm:p-6 space-y-4">
        <div class="f7-section-title flex flex-col sm:flex-row gap-3 sm:items-center justify-between">
            <h2 class="text-lg font-extrabold">Daftar Sesi Audit</h2>
            <div class="flex flex-col sm:flex-row gap-2.5 sm:items-center w-full sm:w-auto">
                <div class="flex-1 sm:w-64">
                    <label for="search-sessions" class="sr-only">Cari kode naskah atau disiplin ilmu</label>
                    <input
                        id="search-sessions"
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari kode / disiplin..."
                        class="f7-input w-full min-h-10 px-3.5 text-sm font-medium"
                    >
                </div>
                <div class="flex items-center gap-2">
                    <label for="status-filter" class="sr-only">Filter status</label>
                    <select
                        id="status-filter"
                        wire:model.live="statusFilter"
                        class="f7-input min-h-10 px-3 text-sm font-semibold"
                    >
                        <option value="all">Semua Status</option>
                        <option value="queued">Antrean</option>
                        <option value="parsing">Ekstraksi</option>
                        <option value="auditing">Audit</option>
                        <option value="completed">Selesai</option>
                        <option value="failed">Gagal</option>
                    </select>
                </div>
            </div>
        </div>

        <div wire:loading.delay class="rounded-full bg-[var(--f7-cream)] border border-[var(--f7-border)] px-4 py-1.5 text-xs font-bold text-[var(--f7-teal-ink)] inline-flex">
            Memuat daftar sesi telaah...
        </div>

        @if ($sessions->isEmpty())
            <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-dashed border-[var(--f7-dashed)] p-10 text-center">
                <p class="text-xl font-extrabold text-[var(--f7-ink)]">Belum ada sesi telaah naskah</p>
                <p class="mt-2 text-sm font-medium text-[var(--f7-muted)] max-w-md mx-auto">
                    Unggah berkas <code class="font-mono text-xs">.pdf</code> atau <code class="font-mono text-xs">.docx</code> untuk memulai audit konsistensi klaim, metodologi, dan kemutakhiran sitasi.
                </p>
                <a href="{{ route('reviews.create') }}" class="mt-5 f7-btn-gold min-h-11 px-6 text-sm">
                    Unggah Naskah Pertama
                </a>
            </div>
        @else
            <div class="overflow-x-auto rounded-2xl border-2 border-[var(--f7-border)]">
                <table class="w-full text-left border-collapse min-w-[660px] text-sm">
                    <thead>
                        <tr class="bg-[var(--f7-cream)] border-b-2 border-[var(--f7-border)] text-[11px] font-extrabold uppercase tracking-wide text-[var(--f7-ink)]">
                            <th class="py-3 px-3">Kode Naskah</th>
                            <th class="py-3 px-3">Target &amp; Disiplin</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-3">Rekomendasi</th>
                            <th class="py-3 px-3">Zero-Retention</th>
                            <th class="py-3 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--f7-border)]">
                        @foreach ($sessions as $session)
                            <tr class="hover:bg-[var(--f7-primary-bg)]/60 transition-colors">
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-mono text-xs font-extrabold text-[var(--f7-ink)] whitespace-nowrap">{{ $session->manuscript_code }}</span>
                                        @if ($session->round_number > 1)
                                            <span class="inline-flex px-2 py-0.5 rounded-full bg-[#FFE47A]/60 border border-[#E6B800] text-[10px] font-extrabold text-[#2C3E50] dark:bg-[#FFD23F]/20 dark:text-[#FFE47A] whitespace-nowrap">
                                                R{{ $session->round_number }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] font-mono text-[var(--f7-muted)] whitespace-nowrap mt-0.5">{{ $session->created_at->format('d M Y, H:i') }}</div>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="text-xs font-extrabold text-[var(--f7-ink)] whitespace-nowrap">{{ $session->tierLabel() }}</span>
                                    <div class="text-xs text-[var(--f7-muted)] mt-0.5">{{ $session->discipline }}</div>
                                </td>
                                <td class="py-3 px-3">
                                    @php
                                        $statusLabel = match ($session->status) {
                                            'completed' => 'Selesai',
                                            'failed' => 'Gagal',
                                            'parsing' => 'Ekstraksi',
                                            'auditing' => 'Audit',
                                            default => 'Antrean',
                                        };
                                        $statusClass = match ($session->status) {
                                            'completed' => 'bg-[var(--f7-primary-bg)] text-[var(--f7-success-ink)] border-[var(--f7-success)]',
                                            'failed' => 'bg-[#FFE8E1] text-[var(--f7-coral-ink)] border-[var(--f7-coral)] dark:bg-[#EF6C4A]/20',
                                            default => 'bg-[#FFE47A]/50 text-[#2C3E50] border-[#E6B800] dark:bg-[#FFD23F]/20 dark:text-[#FFE47A]',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border-2 text-[11px] font-extrabold whitespace-nowrap {{ $statusClass }}">
                                        {{ $statusLabel }} ({{ $session->progress_percentage }}%)
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-xs font-bold text-[var(--f7-ink)]">
                                    {{ $session->final_recommendation ? $session->recommendationLabel() : '-' }}
                                </td>
                                <td class="py-3 px-3 text-xs">
                                    @if ($session->isPurged())
                                        <span class="inline-flex px-2 py-0.5 rounded-full bg-[var(--f7-primary-bg)] text-[var(--f7-success-ink)] font-extrabold whitespace-nowrap">Sudah di-purge</span>
                                        <div class="font-mono text-[11px] text-[var(--f7-muted)] mt-0.5">{{ $session->purged_at->format('d M Y') }}</div>
                                    @elseif ($session->purge_at)
                                        <span class="font-mono font-semibold text-[var(--f7-muted)] whitespace-nowrap">{{ $session->purge_at->format('d M Y') }}</span>
                                    @else
                                        <span class="text-[var(--f7-muted)] font-medium">Manual</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('reviews.show', $session) }}" class="f7-btn-gold min-h-9 px-3 text-xs whitespace-nowrap">
                                            Workbench
                                        </a>
                                        @if (! $session->isPurged() && ! $session->isProcessing())
                                            <button
                                                type="button"
                                                wire:click="confirmPurge('{{ $session->id }}')"
                                                class="f7-btn-teal min-h-9 px-2.5 text-xs whitespace-nowrap"
                                            >
                                                Purge
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($sessions->hasPages())
                <div class="pt-2">
                    {{ $sessions->links() }}
                </div>
            @endif
        @endif
    </section>

    @if ($confirmPurgeSession)
        <div
            class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="purge-dialog-title"
            @keydown.escape.window="$wire.cancelPurge()"
        >
            <div class="f7-card f7-card-coral max-w-md w-full p-6 space-y-4">
                <h2 id="purge-dialog-title" class="text-xl font-extrabold text-[var(--f7-ink)]">Konfirmasi Zero-Retention Purge</h2>
                <p class="text-sm font-medium text-[var(--f7-muted)] leading-relaxed">
                    Berkas fisik naskah <strong class="font-mono text-[var(--f7-ink)]">{{ $confirmPurgeSession->manuscript_code }}</strong> dan seluruh teks mentah IMRaD akan dihapus permanen. Temuan forensik, skor rubrik, dan laporan akhir tetap dapat diakses serta diunduh dalam format <code class="font-mono text-xs">.docx</code>.
                </p>
                <div class="pt-2 flex items-center justify-end gap-3">
                    <button type="button" wire:click="cancelPurge" class="f7-btn-teal min-h-11 px-4 text-xs">
                        Batal
                    </button>
                    <button type="button" wire:click="executePurge" class="f7-btn-coral min-h-11 px-5 text-xs">
                        Hapus Naskah Sekarang
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
