<div
    class="space-y-5"
    @if ($session->isProcessing() && $session->usesStepByStep())
        wire:init="advanceStep"
        x-on:bestari-next-step.window="setTimeout(() => $wire.advanceStep(), 350)"
    @elseif ($session->isProcessing())
        wire:poll.2500ms="refreshSession"
    @endif
>
    {{-- Flip7 Teal Gradient Header Banner --}}
    <header class="rounded-3xl bg-gradient-to-r from-[#177873] via-[#1E8C86] to-[#2BA8A2] p-5 sm:p-6 text-white f7-shadow-teal flex flex-col xl:flex-row xl:items-center justify-between gap-4">
        <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2 text-xs font-bold text-white/85">
                <a href="{{ route('dashboard') }}" class="text-[#FFE47A] hover:underline">Riwayat Telaah</a>
                <span aria-hidden="true">/</span>
                <span class="font-mono text-white">{{ $session->manuscript_code }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="f7-ribbon">Workbench Forensik</span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-black/25 border border-white/30 text-[11px] font-extrabold text-[#FFE47A] whitespace-nowrap">
                    Putaran {{ $session->round_number }}
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold tracking-wide text-white truncate">
                Workbench: {{ $session->manuscript_code }}
            </h1>
            <p class="text-xs font-medium text-white/90">
                {{ $session->tierLabel() }} | {{ $session->discipline }} | {{ $session->journalRubric?->name ?? 'Rubrik Standar' }}
                @if ($session->parentSession)
                    | Revisi dari <a href="{{ route('reviews.show', $session->parentSession) }}" class="font-mono font-bold text-[#FFE47A] hover:underline">{{ $session->parentSession->manuscript_code }}</a>
                @endif
                @if ($session->isPurged())
                    | <span class="font-extrabold text-[#FFE47A]">Naskah di-purge (Zero-Retention)</span>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @if ($session->status === 'completed')
                <a
                    href="{{ route('reviews.create', ['parent' => $session->id]) }}"
                    class="f7-bounce inline-flex items-center justify-center min-h-11 px-4 rounded-full bg-black/25 border-2 border-[#FFE47A]/60 text-xs font-extrabold text-[#FFE47A] hover:bg-black/35 whitespace-nowrap"
                >
                    Audit Revisi (R{{ $session->round_number + 1 }})
                </a>
                <a
                    href="{{ route('reviews.export-pdf', $session) }}"
                    class="f7-bounce inline-flex items-center justify-center min-h-11 px-4 rounded-full bg-black/25 border-2 border-white/35 text-xs font-extrabold text-white hover:bg-black/35 whitespace-nowrap"
                >
                    Unduh PDF
                </a>
                <a
                    href="{{ route('reviews.export-docx', $session) }}"
                    class="f7-btn-gold min-h-11 px-5 text-xs whitespace-nowrap"
                >
                    Unduh .DOCX
                </a>
            @endif

            @if (! $session->isPurged() && ! $session->isProcessing())
                <button
                    type="button"
                    wire:click="$set('confirmPurgeModal', true)"
                    class="f7-bounce inline-flex items-center justify-center min-h-11 px-4 rounded-full bg-black/25 border-2 border-white/35 text-xs font-bold text-white hover:bg-black/35 whitespace-nowrap"
                >
                    Purge Naskah
                </button>
            @endif
        </div>
    </header>

    @if ($statusMessage)
        <div class="f7-card f7-card-teal p-3.5 text-sm font-semibold text-[var(--f7-ink)] flex items-center justify-between gap-2" role="status">
            <span>{{ $statusMessage }}</span>
            <button type="button" wire:click="$set('statusMessage', '')" class="f7-btn-teal min-h-8 px-3 text-xs">Tutup</button>
        </div>
    @endif

    @if ($errorMessage)
        <div class="f7-card f7-card-coral p-3.5 text-sm font-semibold text-[var(--f7-coral-ink)]" role="alert">
            {{ $errorMessage }}
        </div>
    @endif

    @if ($session->isProcessing())
        <section class="f7-card f7-card-teal p-6 sm:p-10 max-w-2xl mx-auto my-8 space-y-6">
            <div>
                <p class="font-mono text-xs font-extrabold uppercase tracking-wider text-[var(--f7-teal-ink)]">
                    {{ $session->usesStepByStep() ? 'Pemrosesan Bertahap Aktif (Ramah Hosting)' : 'Pipeline Asinkron Berjalan' }}
                </p>
                <h2 class="text-2xl font-extrabold text-[var(--f7-ink)] mt-1">{{ $session->current_stage_label ?? 'Memproses naskah...' }}</h2>
                <p class="text-sm font-medium text-[var(--f7-muted)] mt-2">
                    @if ($session->usesStepByStep())
                        Setiap tahap dijalankan bergiliran langsung dari halaman ini agar bebas timeout. Biarkan tab tetap terbuka hingga mencapai 100%; jika tertutup, proses berlanjut otomatis saat halaman dibuka kembali.
                    @else
                        Halaman ini memperbarui progres secara otomatis setiap 2,5 detik.
                    @endif
                </p>
            </div>

            <div>
                <div class="flex justify-between text-xs font-mono font-bold text-[var(--f7-muted)] mb-2">
                    <span>Progres</span>
                    <span class="text-[var(--f7-teal-ink)]">{{ $session->progress_percentage }}%</span>
                </div>
                <div class="f7-progress-track">
                    <div class="f7-progress-fill" style="width: {{ $session->progress_percentage }}%"></div>
                </div>
            </div>

            <ol class="space-y-2.5 text-sm">
                @foreach ([
                    [15, 'Ekstraksi PDF/DOCX dan segmentasi IMRaD'],
                    [40, $session->isRevisionRound() ? 'Verifikasi tindak lanjut revisi dan tanggapan penulis' : 'Audit konsistensi klaim-bukti dan kebaruan'],
                    [65, 'Audit replikabilitas metodologi dan validitas'],
                    [85, 'Audit kemutakhiran sitasi 2022-2026'],
                    [100, 'Sintesis laporan akhir dan skor rubrik OJS'],
                ] as [$pct, $label])
                    <li class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] px-4 py-3 flex items-center justify-between gap-4">
                        <span class="{{ $session->progress_percentage >= $pct ? 'text-[var(--f7-ink)] font-bold' : 'text-[var(--f7-muted)] font-medium' }}">{{ $label }}</span>
                        <span class="rounded-full px-2.5 py-0.5 font-mono text-xs font-extrabold {{ $session->progress_percentage >= $pct ? 'bg-[#FFD23F] text-[#2C3E50]' : 'bg-[var(--f7-card)] text-[var(--f7-muted)]' }}">
                            {{ $session->progress_percentage >= $pct ? 'SELESAI' : $pct.'%' }}
                        </span>
                    </li>
                @endforeach
            </ol>
        </section>
    @elseif ($session->status === 'failed')
        <section class="f7-card f7-card-coral p-6 sm:p-8 max-w-2xl mx-auto my-8 space-y-4" role="alert">
            <h2 class="text-2xl font-extrabold text-[var(--f7-ink)]">Proses audit forensik gagal</h2>
            <p class="text-sm font-medium text-[var(--f7-coral-ink)] leading-relaxed">
                {{ $session->error_message ?: 'Terjadi kendala saat memproses naskah.' }}
            </p>
            @if ($session->credit_refunded)
                <p class="text-sm font-bold text-[var(--f7-success-ink)]">
                    1 kredit telaah telah dikembalikan secara otomatis ke saldo akun Anda.
                </p>
            @endif
            <div class="pt-2 flex flex-wrap gap-3">
                @if (! $session->isPurged())
                    <button type="button" wire:click="retrySession" wire:loading.attr="disabled" wire:target="retrySession" class="f7-btn-gold min-h-11 px-5 text-xs">
                        <span wire:loading.remove wire:target="retrySession">Ulangi dari Tahap Gagal</span>
                        <span wire:loading wire:target="retrySession">Menyiapkan ulang...</span>
                    </button>
                @endif
                <a href="{{ route('reviews.create') }}" class="f7-btn-teal min-h-11 px-5 text-xs">
                    Unggah Ulang Naskah
                </a>
                <a href="{{ route('dashboard') }}" class="f7-btn-teal min-h-11 px-4 text-xs">
                    Kembali ke Riwayat
                </a>
            </div>
        </section>
    @else
        <div class="lg:hidden rounded-full bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-1 flex gap-1" role="tablist" aria-label="Pilih panel workbench">
            <button
                type="button"
                role="tab"
                wire:click="$set('mobilePane', 'manuscript')"
                :aria-selected="{{ $mobilePane === 'manuscript' ? 'true' : 'false' }}"
                class="flex-1 min-h-11 rounded-full text-xs font-extrabold transition-colors {{ $mobilePane === 'manuscript' ? 'f7-btn-gold' : 'text-[var(--f7-muted)]' }}"
            >
                Naskah IMRaD
            </button>
            <button
                type="button"
                role="tab"
                wire:click="$set('mobilePane', 'review')"
                :aria-selected="{{ $mobilePane === 'review' ? 'true' : 'false' }}"
                class="flex-1 min-h-11 rounded-full text-xs font-extrabold transition-colors {{ $mobilePane === 'review' ? 'f7-btn-gold' : 'text-[var(--f7-muted)]' }}"
            >
                Panel Telaah
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Panel Kiri: Inspector Teks Naskah IMRaD (45% / 5 cols) --}}
            <script type="application/json" id="bestari-chunks-{{ $session->id }}">{!! json_encode($chunksMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
            <section
                class="lg:col-span-5 f7-card f7-card-teal overflow-hidden flex flex-col lg:sticky lg:top-6 lg:max-h-[calc(100vh-3rem)] {{ $mobilePane !== 'manuscript' ? 'hidden lg:flex' : 'flex' }}"
                x-data="window.bestariManuscriptInspector('bestari-chunks-{{ $session->id }}', @entangle('activeSection'))"
                @highlight-quote.window="applyQuote($event.detail.section, $event.detail.quote)"
            >
                <div class="p-4 border-b-2 border-dashed border-[var(--f7-dashed)] space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-extrabold text-[var(--f7-teal-ink)]">Inspector Naskah IMRaD</h2>
                        <template x-if="activeQuote">
                            <button type="button" @click="activeQuote = ''" class="text-xs font-extrabold text-[var(--f7-coral-ink)] hover:underline">
                                Hapus Sorotan
                            </button>
                        </template>
                    </div>

                    @if ($session->isPurged())
                        <div class="p-3 rounded-2xl border-2 border-[var(--f7-border)] bg-[var(--f7-cream)] text-xs font-medium text-[var(--f7-ink)]">
                            <strong>Zero-Retention aktif:</strong> Berkas fisik dan teks mentah naskah telah dihapus permanen pada {{ $session->purged_at->format('d M Y, H:i') }}. Seluruh temuan forensik dan laporan akhir di panel kanan tetap utuh.
                        </div>
                    @else
                        <div>
                            <label for="manuscript-search" class="sr-only">Cari kata atau kalimat dalam bagian naskah</label>
                            <input
                                id="manuscript-search"
                                type="search"
                                x-model="searchQuery"
                                @input="activeQuote = ''"
                                placeholder="Cari kalimat pada bagian aktif..."
                                class="f7-input w-full min-h-10 px-3.5 text-sm font-medium"
                            >
                        </div>
                    @endif

                    <div class="flex flex-wrap gap-1.5" role="tablist" aria-label="Bagian IMRaD">
                        @foreach ($chunksMap as $key => $info)
                            <button
                                type="button"
                                role="tab"
                                @click="activeSection = '{{ $key }}'; activeQuote = ''"
                                :class="activeSection === '{{ $key }}' ? 'f7-nav-active' : 'bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] text-[var(--f7-muted)] font-bold hover:border-[var(--f7-teal)]'"
                                class="f7-bounce px-3 min-h-9 rounded-full text-xs whitespace-nowrap"
                            >
                                {{ $info['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div x-ref="manuscriptBody" class="p-5 overflow-y-auto flex-1 font-serif text-[15px] leading-[1.75] text-[var(--f7-ink)] min-h-[260px]">
                    @if ($session->isPurged())
                        <p class="text-sm font-sans text-[var(--f7-muted)] italic">
                            Teks mentah sudah dibersihkan demi kerahasiaan naskah.
                        </p>
                    @else
                        <template x-if="chunks[activeSection]?.text">
                            <div x-html="renderedText()" class="break-words"></div>
                        </template>
                        <template x-if="!chunks[activeSection]?.text">
                            <p class="text-sm font-sans text-[var(--f7-muted)] italic">
                                Tidak ada teks yang terdeteksi pada bagian ini.
                            </p>
                        </template>

                        <template x-if="activeSection === 'references' && chunks['references']?.metadata?.total_references">
                            <div class="mt-6 pt-4 border-t-2 border-dashed border-[var(--f7-dashed)] font-sans text-xs text-[var(--f7-muted)] space-y-1">
                                <p><strong class="text-[var(--f7-ink)]">Statistik Deterministik Pustaka:</strong></p>
                                <p>Estimasi entri pustaka: <span class="font-mono font-bold text-[var(--f7-ink)]" x-text="chunks['references'].metadata.total_references"></span></p>
                                <p>Sebutan tahun 2022-2026: <span class="font-mono font-bold text-[var(--f7-ink)]" x-text="chunks['references'].metadata.recent_references_2022_2026"></span> (<span class="font-mono font-extrabold text-[var(--f7-teal-ink)]" x-text="chunks['references'].metadata.recent_ratio_percent + '%'"></span>)</p>
                            </div>
                        </template>

                        <template x-if="activeSection === 'references' && chunks['references']?.metadata?.cross_check">
                            <div class="mt-4 rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-3.5 font-sans text-xs space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="font-extrabold text-[var(--f7-teal-ink)]">Ringkasan Integritas Sitasi</p>
                                    <span class="rounded-full bg-[var(--f7-card)] border border-[var(--f7-border)] px-2 py-0.5 font-mono text-[10px] font-bold text-[var(--f7-ink)]" x-text="chunks['references'].metadata.cross_check.style === 'numeric' ? 'IEEE/Numerik' : (chunks['references'].metadata.cross_check.style === 'author_year' ? 'APA/Harvard' : 'Umum')"></span>
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-[11px]">
                                    <p class="text-[var(--f7-muted)]">Sitasi teks: <strong class="font-mono text-[var(--f7-ink)]" x-text="chunks['references'].metadata.cross_check.in_text_count"></strong></p>
                                    <p class="text-[var(--f7-muted)]">Entri pustaka: <strong class="font-mono text-[var(--f7-ink)]" x-text="chunks['references'].metadata.cross_check.reference_count"></strong></p>
                                    <p class="text-[var(--f7-muted)]">Sitasi yatim: <strong class="font-mono text-[var(--f7-coral-ink)]" x-text="(chunks['references'].metadata.cross_check.orphan_citations || []).length"></strong></p>
                                    <p class="text-[var(--f7-muted)]">Belum disitir: <strong class="font-mono text-[var(--f7-coral-ink)]" x-text="(chunks['references'].metadata.cross_check.uncited_references || []).length"></strong></p>
                                </div>
                                <template x-if="(chunks['references'].metadata.cross_check.orphan_citations || []).length > 0">
                                    <div class="pt-1 border-t border-dashed border-[var(--f7-dashed)]">
                                        <p class="font-bold text-[var(--f7-coral-ink)] mb-1">Sitasi tanpa entri pustaka:</p>
                                        <ul class="list-disc list-inside space-y-0.5 text-[11px] text-[var(--f7-ink)] font-mono">
                                            <template x-for="item in chunks['references'].metadata.cross_check.orphan_citations.slice(0, 6)" :key="'o-' + item">
                                                <li x-text="item"></li>
                                            </template>
                                        </ul>
                                    </div>
                                </template>
                                <template x-if="(chunks['references'].metadata.cross_check.uncited_references || []).length > 0">
                                    <div class="pt-1 border-t border-dashed border-[var(--f7-dashed)]">
                                        <p class="font-bold text-[var(--f7-ink)] mb-1">Pustaka tidak terdeteksi disitir:</p>
                                        <ul class="list-disc list-inside space-y-0.5 text-[11px] text-[var(--f7-muted)]">
                                            <template x-for="item in chunks['references'].metadata.cross_check.uncited_references.slice(0, 5)" :key="'u-' + item">
                                                <li class="truncate" x-text="item"></li>
                                            </template>
                                        </ul>
                                    </div>
                                </template>
                            </div>
                        </template>
                    @endif
                </div>
            </section>

            {{-- Panel Kanan: Workbench Telaah (55% / 7 cols) --}}
            <section class="lg:col-span-7 f7-card f7-card-sky overflow-hidden {{ $mobilePane !== 'review' ? 'hidden lg:block' : 'block' }}">
                <div class="border-b-2 border-dashed border-[var(--f7-dashed)] bg-[var(--f7-cream)] p-3 flex flex-wrap gap-2" role="tablist" aria-label="Tab ruang kerja telaah">
                    <button
                        type="button"
                        role="tab"
                        wire:click="$set('activeTab', 'findings')"
                        :aria-selected="{{ $activeTab === 'findings' ? 'true' : 'false' }}"
                        class="min-h-10 px-4 text-xs whitespace-nowrap {{ $activeTab === 'findings' ? 'f7-btn-gold' : 'f7-bounce rounded-full bg-[var(--f7-card)] border-2 border-[var(--f7-border)] font-bold text-[var(--f7-muted)] hover:border-[var(--f7-teal)]' }}"
                    >
                        Temuan Forensik ({{ $severityCounts['all'] }})
                    </button>
                    <button
                        type="button"
                        role="tab"
                        wire:click="$set('activeTab', 'rubric')"
                        :aria-selected="{{ $activeTab === 'rubric' ? 'true' : 'false' }}"
                        class="min-h-10 px-4 text-xs whitespace-nowrap {{ $activeTab === 'rubric' ? 'f7-btn-gold' : 'f7-bounce rounded-full bg-[var(--f7-card)] border-2 border-[var(--f7-border)] font-bold text-[var(--f7-muted)] hover:border-[var(--f7-teal)]' }}"
                    >
                        Rubrik &amp; Form OJS
                    </button>
                    <button
                        type="button"
                        role="tab"
                        wire:click="$set('activeTab', 'report')"
                        :aria-selected="{{ $activeTab === 'report' ? 'true' : 'false' }}"
                        class="min-h-10 px-4 text-xs whitespace-nowrap {{ $activeTab === 'report' ? 'f7-btn-gold' : 'f7-bounce rounded-full bg-[var(--f7-card)] border-2 border-[var(--f7-border)] font-bold text-[var(--f7-muted)] hover:border-[var(--f7-teal)]' }}"
                    >
                        Laporan Final &amp; Ekspor
                    </button>
                </div>

                <div class="p-4 sm:p-6">
                    @if ($activeTab === 'findings')
                        <div class="space-y-5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach (['all' => 'Semua', 'critical' => 'Kritis', 'major' => 'Mayor', 'minor' => 'Minor', 'praise' => 'Apresiasi'] as $sevKey => $sevLabel)
                                        <button
                                            type="button"
                                            wire:click="$set('severityFilter', '{{ $sevKey }}')"
                                            class="min-h-9 px-3 rounded-full text-xs font-bold whitespace-nowrap {{ $severityFilter === $sevKey ? 'f7-nav-active' : 'f7-bounce bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] text-[var(--f7-muted)] hover:border-[var(--f7-teal)]' }}"
                                        >
                                            {{ $sevLabel }} ({{ $severityCounts[$sevKey] }})
                                        </button>
                                    @endforeach
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <label for="pillar-filter" class="sr-only">Filter pilar audit</label>
                                    <select id="pillar-filter" wire:model.live="pillarFilter" class="f7-input min-h-9 px-2.5 text-xs font-semibold">
                                        <option value="all">Semua Pilar</option>
                                        <option value="claim_evidence">Klaim &amp; Bukti</option>
                                        <option value="novelty">Kebaruan</option>
                                        <option value="methodology">Metodologi</option>
                                        <option value="citation">Sitasi &amp; SOTA</option>
                                        <option value="editorial">Editorial</option>
                                    </select>
                                    <button
                                        type="button"
                                        wire:click="$toggle('showManualForm')"
                                        class="f7-btn-teal min-h-9 px-3.5 text-xs whitespace-nowrap shrink-0"
                                    >
                                        + Catatan Manual
                                    </button>
                                </div>
                            </div>

                            @if ($showManualForm)
                                <form wire:submit="addManualFinding" class="f7-card f7-card-gold p-4 space-y-3">
                                    <h3 class="text-base font-extrabold text-[var(--f7-ink)]">Tambah Catatan Telaah Manual</h3>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <div>
                                            <label for="manual-pillar" class="block text-xs font-bold text-[var(--f7-muted)] mb-1">Pilar</label>
                                            <select id="manual-pillar" wire:model="manualPillar" class="f7-input w-full min-h-10 px-2.5 text-sm font-semibold">
                                                <option value="claim_evidence">Klaim &amp; Bukti</option>
                                                <option value="novelty">Kebaruan</option>
                                                <option value="methodology">Metodologi</option>
                                                <option value="citation">Sitasi &amp; SOTA</option>
                                                <option value="editorial">Editorial</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="manual-severity" class="block text-xs font-bold text-[var(--f7-muted)] mb-1">Tingkat</label>
                                            <select id="manual-severity" wire:model="manualSeverity" class="f7-input w-full min-h-10 px-2.5 text-sm font-semibold">
                                                <option value="critical">Kritis</option>
                                                <option value="major">Mayor</option>
                                                <option value="minor">Minor</option>
                                                <option value="praise">Apresiasi</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="manual-section" class="block text-xs font-bold text-[var(--f7-muted)] mb-1">Bagian</label>
                                            <select id="manual-section" wire:model="manualSection" class="f7-input w-full min-h-10 px-2.5 text-sm font-semibold">
                                                <option value="abstract">Abstrak</option>
                                                <option value="introduction">Pendahuluan</option>
                                                <option value="methods">Metodologi</option>
                                                <option value="results_discussion">Hasil &amp; Pembahasan</option>
                                                <option value="conclusion">Kesimpulan</option>
                                                <option value="references">Daftar Pustaka</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div>
                                        <label for="manual-quote" class="block text-xs font-bold text-[var(--f7-muted)] mb-1">Kutipan langsung dari naskah (opsional)</label>
                                        <textarea id="manual-quote" wire:model="manualQuote" rows="2" class="f7-input w-full p-2.5 text-sm"></textarea>
                                    </div>
                                    <div>
                                        <label for="manual-analysis" class="block text-xs font-bold text-[var(--f7-muted)] mb-1">Analisis Forensik</label>
                                        <textarea id="manual-analysis" wire:model="manualAnalysis" rows="2" class="f7-input w-full p-2.5 text-sm"></textarea>
                                        @error('manualAnalysis') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="manual-comment" class="block text-xs font-bold text-[var(--f7-muted)] mb-1">Saran Komentar untuk Penulis</label>
                                        <textarea id="manual-comment" wire:model="manualComment" rows="2" class="f7-input w-full p-2.5 text-sm"></textarea>
                                        @error('manualComment') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="flex justify-end gap-2">
                                        <button type="button" wire:click="$set('showManualForm', false)" class="f7-btn-teal min-h-10 px-4 text-xs">Batal</button>
                                        <button type="submit" class="f7-btn-gold min-h-10 px-5 text-xs">Simpan Catatan</button>
                                    </div>
                                </form>
                            @endif

                            @if ($findings->isEmpty())
                                <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-dashed border-[var(--f7-dashed)] p-8 text-center text-sm font-semibold text-[var(--f7-muted)]">
                                    Tidak ada temuan yang cocok dengan filter aktif.
                                </div>
                            @else
                                <div class="space-y-4">
                                    @foreach ($findings as $finding)
                                        @php
                                            $cardTone = match ($finding->severity) {
                                                'critical' => 'f7-card-coral',
                                                'major' => 'f7-card-gold',
                                                'praise' => 'f7-card-teal',
                                                default => 'f7-card-sky',
                                            };
                                            $sevStyle = match ($finding->severity) {
                                                'critical' => 'bg-[#FFE8E1] text-[var(--f7-coral-ink)] border-[var(--f7-coral)] dark:bg-[#EF6C4A]/20',
                                                'major' => 'bg-[#FFE47A]/50 text-[#2C3E50] border-[#E6B800] dark:bg-[#FFD23F]/20 dark:text-[#FFE47A]',
                                                'praise' => 'bg-[var(--f7-primary-bg)] text-[var(--f7-success-ink)] border-[var(--f7-success)]',
                                                default => 'bg-[var(--f7-cream)] text-[var(--f7-sky-ink)] border-[var(--f7-sky)]',
                                            };
                                        @endphp
                                        <article wire:key="finding-{{ $finding->id }}" class="f7-card {{ $cardTone }} p-4 sm:p-5 space-y-3">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="px-2.5 py-0.5 rounded-full border-2 text-[11px] font-extrabold whitespace-nowrap {{ $sevStyle }}">{{ $finding->severityLabel() }}</span>
                                                    @if ($finding->is_deterministic)
                                                        <span class="px-2.5 py-0.5 rounded-full border-2 border-[var(--f7-teal)] bg-[var(--f7-primary-bg)] text-[10px] font-extrabold text-[var(--f7-teal-ink)] whitespace-nowrap">Deterministik</span>
                                                    @endif
                                                    @if ($finding->resolutionLabel())
                                                        @php
                                                            $resStyle = match ($finding->resolution_status) {
                                                                'resolved' => 'bg-[var(--f7-primary-bg)] text-[var(--f7-success-ink)] border-[var(--f7-success)]',
                                                                'partial' => 'bg-[#FFE47A]/50 text-[#2C3E50] border-[#E6B800] dark:bg-[#FFD23F]/20 dark:text-[#FFE47A]',
                                                                default => 'bg-[#FFE8E1] text-[var(--f7-coral-ink)] border-[var(--f7-coral)] dark:bg-[#EF6C4A]/20',
                                                            };
                                                        @endphp
                                                        <span class="px-2.5 py-0.5 rounded-full border-2 text-[10px] font-extrabold whitespace-nowrap {{ $resStyle }}">{{ $finding->resolutionLabel() }}</span>
                                                    @endif
                                                    <span class="text-xs font-extrabold text-[var(--f7-ink)]">{{ $finding->pillarLabel() }}</span>
                                                    <span class="font-mono text-xs text-[var(--f7-muted)]">{{ $finding->section_reference }}</span>
                                                </div>

                                                <label class="inline-flex items-center gap-2 text-xs font-bold text-[var(--f7-ink)]">
                                                    <input
                                                        type="checkbox"
                                                        wire:click="toggleFindingIncluded({{ $finding->id }})"
                                                        @checked($findingIncluded[$finding->id] ?? $finding->is_included_in_report)
                                                        class="w-4 h-4 rounded border-2 border-[var(--f7-teal)]"
                                                    >
                                                    <span>Sertakan di laporan</span>
                                                </label>
                                            </div>

                                            @if (filled($finding->verbatim_quote))
                                                <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] px-4 py-3 space-y-2">
                                                    <blockquote class="font-serif italic text-sm leading-relaxed text-[var(--f7-ink)]">
                                                        "{{ $finding->verbatim_quote }}"
                                                    </blockquote>
                                                    @if (! $session->isPurged())
                                                        <button
                                                            type="button"
                                                            wire:click="jumpToQuote('{{ $finding->section_reference }}', {{ Js::from($finding->verbatim_quote) }})"
                                                            class="f7-btn-teal min-h-8 px-3 text-[11px]"
                                                        >
                                                            Lihat di Naskah
                                                        </button>
                                                    @endif
                                                </div>
                                            @endif

                                            <div class="text-sm">
                                                <p class="font-extrabold text-[var(--f7-ink)]">Analisis Forensik</p>
                                                <p class="text-[var(--f7-muted)] font-medium mt-0.5 leading-relaxed">{{ $finding->forensic_analysis }}</p>
                                            </div>

                                            <div>
                                                <label for="comment-{{ $finding->id }}" class="block text-xs font-bold text-[var(--f7-ink)] mb-1">
                                                    Komentar untuk Penulis (auto-save saat keluar fokus)
                                                </label>
                                                <textarea
                                                    id="comment-{{ $finding->id }}"
                                                    wire:model.blur="findingComments.{{ $finding->id }}"
                                                    wire:change="saveFindingComment({{ $finding->id }})"
                                                    rows="4"
                                                    class="f7-input w-full p-2.5 text-sm"
                                                ></textarea>
                                            </div>

                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                @if ($session->isRevisionRound() || $finding->resolution_status !== null)
                                                    <div class="flex items-center gap-2">
                                                        <label for="res-{{ $finding->id }}" class="text-xs font-bold text-[var(--f7-muted)]">Status Revisi:</label>
                                                        <select
                                                            id="res-{{ $finding->id }}"
                                                            wire:change="updateFindingResolution({{ $finding->id }}, $event.target.value)"
                                                            class="f7-input min-h-8 px-2 text-xs font-semibold"
                                                        >
                                                            <option value="resolved" @selected($finding->resolution_status === 'resolved')>Terselesaikan</option>
                                                            <option value="partial" @selected($finding->resolution_status === 'partial')>Parsial</option>
                                                            <option value="unresolved" @selected($finding->resolution_status === 'unresolved' || $finding->resolution_status === null)>Belum Selesai</option>
                                                        </select>
                                                    </div>
                                                @else
                                                    <span></span>
                                                @endif
                                                <button
                                                    type="button"
                                                    wire:click="deleteFinding({{ $finding->id }})"
                                                    wire:confirm="Hapus temuan ini dari sesi telaah?"
                                                    class="text-xs font-bold text-[var(--f7-muted)] hover:text-[var(--f7-coral-ink)] min-h-8 px-2"
                                                >
                                                    Hapus Temuan
                                                </button>
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @elseif ($activeTab === 'rubric')
                        <div class="space-y-5">
                            <div class="f7-section-title flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <h2 class="text-xl font-extrabold">Penilaian Rubrik OJS</h2>
                                    <p class="text-xs font-medium text-[var(--f7-muted)] mt-0.5">Skor dan justifikasi tersimpan otomatis untuk diekspor ke <code class="font-mono text-xs">.docx</code>.</p>
                                </div>
                                <div class="rounded-full bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] px-4 py-1.5 text-xs font-mono font-extrabold whitespace-nowrap shrink-0">
                                    Skor terbobot: <strong class="text-[var(--f7-teal-ink)]">{{ $weightedScore }}</strong> / {{ $totalWeight > 0 ? $totalWeight : 100 }}
                                </div>
                            </div>

                            @if (empty($rubricScores))
                                <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-dashed border-[var(--f7-dashed)] p-8 text-center text-sm font-semibold text-[var(--f7-muted)]">
                                    Skor rubrik belum tersedia. Jalankan kompilasi ulang di tab Laporan Final untuk membentuk skor otomatis.
                                </div>
                            @else
                                <div class="space-y-4">
                                    @foreach ($rubricScores as $idx => $criterion)
                                        <div wire:key="rubric-score-{{ $idx }}" class="f7-card f7-card-teal p-4 space-y-3">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <h3 class="text-sm font-extrabold text-[var(--f7-ink)]">{{ $criterion['label'] }}</h3>
                                                    <p class="text-xs font-mono font-bold text-[var(--f7-muted)]">Bobot: {{ $criterion['weight'] ?? 0 }}%</p>
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    <label for="score-{{ $idx }}" class="text-xs font-bold text-[var(--f7-muted)]">Skor</label>
                                                    <input
                                                        id="score-{{ $idx }}"
                                                        type="number"
                                                        min="1"
                                                        max="{{ $criterion['max_score'] ?? 5 }}"
                                                        wire:model.blur="rubricScores.{{ $idx }}.score"
                                                        wire:change="saveRubricScores"
                                                        class="f7-input w-20 min-h-10 px-2.5 text-sm font-mono font-extrabold text-center"
                                                    >
                                                    <span class="text-xs font-mono font-bold text-[var(--f7-muted)]">/ {{ $criterion['max_score'] ?? 5 }}</span>
                                                </div>
                                            </div>

                                            <div>
                                                <label for="justification-{{ $idx }}" class="block text-xs font-bold text-[var(--f7-muted)] mb-1">Justifikasi Penilai</label>
                                                <textarea
                                                    id="justification-{{ $idx }}"
                                                    wire:model.blur="rubricScores.{{ $idx }}.justification"
                                                    wire:change="saveRubricScores"
                                                    rows="4"
                                                    class="f7-input w-full p-2.5 text-sm"
                                                ></textarea>
                                            </div>

                                            <div class="flex justify-end" x-data="{ copied: false }">
                                                <button
                                                    type="button"
                                                    @click="
                                                        const text = @js($criterion['label']).concat(': ', $wire.get('rubricScores.{{ $idx }}.score'), '/', @js($criterion['max_score'] ?? 5), '\n', $wire.get('rubricScores.{{ $idx }}.justification') || '');
                                                        navigator.clipboard.writeText(text);
                                                        copied = true;
                                                        setTimeout(() => copied = false, 2000);
                                                    "
                                                    class="f7-btn-teal min-h-9 px-3.5 text-xs"
                                                >
                                                    <span x-show="!copied">Salin Kriteria</span>
                                                    <span x-show="copied" x-cloak class="font-extrabold">Tersalin</span>
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="flex justify-end">
                                    <button type="button" wire:click="saveRubricScores" class="f7-btn-gold min-h-11 px-6 text-xs">
                                        Simpan Semua Skor Rubrik
                                    </button>
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="space-y-5">
                            <div class="f7-section-title flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <h2 class="text-xl font-extrabold">Laporan Final &amp; Ekspor</h2>
                                    <p class="text-xs font-medium text-[var(--f7-muted)] mt-0.5">{{ $includedCount }} temuan terpilih siap dikompilasi ke laporan akhir.</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2" x-data="{ ojsCopied: false }">
                                    <button
                                        type="button"
                                        @click="navigator.clipboard.writeText(@js($ojsQuickCopyText)); ojsCopied = true; setTimeout(() => ojsCopied = false, 2200);"
                                        class="f7-btn-gold min-h-11 px-4 text-xs whitespace-nowrap shrink-0"
                                    >
                                        <span x-show="!ojsCopied">Salin Paket OJS 3.x</span>
                                        <span x-show="ojsCopied" x-cloak class="font-extrabold">Paket OJS Tersalin</span>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="recompileReport"
                                        wire:loading.attr="disabled"
                                        wire:target="recompileReport"
                                        class="f7-btn-teal min-h-11 px-4 text-xs whitespace-nowrap shrink-0"
                                    >
                                        <span wire:loading.remove wire:target="recompileReport">Kompilasi Ulang</span>
                                        <span wire:loading wire:target="recompileReport">Menyusun ulang...</span>
                                    </button>
                                </div>
                            </div>

                            <form wire:submit="saveFinalReport" class="space-y-5">
                                <div>
                                    <label for="final-recommendation" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Rekomendasi Keputusan Akhir</label>
                                    <select id="final-recommendation" wire:model="finalRecommendation" class="f7-input w-full sm:w-72 min-h-11 px-3 text-sm font-semibold">
                                        <option value="accept">Accept Submission</option>
                                        <option value="minor">Minor Revisions Required</option>
                                        <option value="major">Major Revisions Required</option>
                                        <option value="reject">Reject Submission</option>
                                    </select>
                                </div>

                                <div class="space-y-2" x-data="{ copied: false }">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <label for="comments-author" class="text-sm font-extrabold text-[var(--f7-ink)]">Comments to Author (Markdown)</label>
                                        <div class="flex items-center gap-2">
                                            <button type="button" wire:click="$toggle('previewMarkdown')" class="f7-btn-teal min-h-9 px-3.5 text-xs">
                                                {{ $previewMarkdown ? 'Mode Editor' : 'Pratinjau' }}
                                            </button>
                                            <button
                                                type="button"
                                                @click="navigator.clipboard.writeText($wire.get('commentsToAuthor') || ''); copied = true; setTimeout(() => copied = false, 2000);"
                                                class="f7-btn-teal min-h-9 px-3.5 text-xs"
                                            >
                                                <span x-show="!copied">Salin</span>
                                                <span x-show="copied" x-cloak class="font-extrabold">Tersalin</span>
                                            </button>
                                        </div>
                                    </div>

                                    @if ($previewMarkdown)
                                        <div class="p-4 rounded-2xl border-2 border-[var(--f7-border)] bg-[var(--f7-cream)] prose prose-sm max-w-none text-[var(--f7-ink)] leading-relaxed">
                                            {!! \Illuminate\Support\Str::markdown($commentsToAuthor, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                                        </div>
                                    @else
                                        <textarea id="comments-author" wire:model="commentsToAuthor" rows="12" class="f7-input w-full p-3 font-mono text-xs sm:text-sm leading-relaxed"></textarea>
                                    @endif
                                </div>

                                <div class="space-y-2" x-data="{ copied: false }">
                                    <div class="flex items-center justify-between gap-2">
                                        <label for="confidential-editor" class="text-sm font-extrabold text-[var(--f7-coral-ink)]">Confidential Comments to Editor</label>
                                        <button
                                            type="button"
                                            @click="navigator.clipboard.writeText($wire.get('confidentialToEditor') || ''); copied = true; setTimeout(() => copied = false, 2000);"
                                            class="f7-btn-teal min-h-9 px-3.5 text-xs"
                                        >
                                            <span x-show="!copied">Salin</span>
                                            <span x-show="copied" x-cloak class="font-extrabold">Tersalin</span>
                                        </button>
                                    </div>
                                    <textarea id="confidential-editor" wire:model="confidentialToEditor" rows="5" class="f7-input w-full p-3 text-sm leading-relaxed"></textarea>
                                </div>

                                <div class="pt-4 border-t-2 border-dashed border-[var(--f7-dashed)] flex flex-wrap items-center justify-between gap-2.5">
                                    <button type="submit" class="f7-btn-teal min-h-11 px-5 text-xs whitespace-nowrap">
                                        Simpan Laporan
                                    </button>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('reviews.export-pdf', $session) }}" class="f7-btn-teal min-h-11 px-4 text-xs whitespace-nowrap">
                                            Unduh PDF
                                        </a>
                                        <a href="{{ route('reviews.export-docx', $session) }}" class="f7-btn-gold min-h-11 px-5 text-xs whitespace-nowrap">
                                            Unduh .DOCX
                                        </a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    @endif

    @if ($confirmPurgeModal)
        <div
            class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="workbench-purge-title"
            @keydown.escape.window="$wire.set('confirmPurgeModal', false)"
        >
            <div class="f7-card f7-card-coral max-w-md w-full p-6 space-y-4">
                <h2 id="workbench-purge-title" class="text-xl font-extrabold text-[var(--f7-ink)]">Hapus Naskah Asli (Zero-Retention)</h2>
                <p class="text-sm font-medium text-[var(--f7-muted)] leading-relaxed">
                    Tindakan ini menghapus berkas fisik naskah dari penyimpanan privat dan mengosongkan teks mentah IMRaD. Temuan forensik, rubrik, dan laporan akhir tetap utuh.
                </p>
                <div class="pt-2 flex justify-end gap-3">
                    <button type="button" wire:click="$set('confirmPurgeModal', false)" class="f7-btn-teal min-h-11 px-4 text-xs">Batal</button>
                    <button type="button" wire:click="executePurge" class="f7-btn-coral min-h-11 px-5 text-xs">Konfirmasi Purge</button>
                </div>
            </div>
        </div>
    @endif
</div>
