<div class="space-y-6">
    {{-- Flip7 Teal Gradient Round-Bar Header Banner --}}
    <header class="rounded-3xl bg-gradient-to-r from-[#177873] via-[#1E8C86] to-[#2BA8A2] p-5 sm:p-7 text-white f7-shadow-teal relative overflow-hidden">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5 relative z-10">
            <div class="space-y-2.5 min-w-0">
                <div class="ml-2.5">
                    <span class="f7-ribbon">Pusat Kendali</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-wide text-white leading-tight">
                    Dashboard Super Admin
                </h1>
                <p class="text-sm font-medium text-white/90">
                    Metrik periode <strong class="text-[#FFE47A]">{{ $periodLabel }}</strong>. Diperbarui <span class="font-mono text-xs">{{ now()->format('d M Y, H:i') }}</span>.
                </p>
            </div>

            {{-- Flip7 Target Score Panel --}}
            <div class="rounded-2xl bg-black/25 border-2 border-white/25 px-5 py-3.5 min-w-[210px] text-left md:text-right shrink-0">
                <p class="text-[11px] font-bold tracking-widest uppercase text-white/80">Total Kumulatif</p>
                <p class="mt-1 font-mono text-2xl sm:text-3xl font-extrabold text-[#FFD23F] tracking-tight" style="text-shadow: 0 2px 6px rgba(0,0,0,0.28);">
                    Rp{{ number_format($revenueTotalAllTime, 0, ',', '.') }}
                </p>
                <p class="text-[11px] font-medium text-white/75 mt-0.5">
                    Pendapatan lunas sepanjang waktu
                </p>
            </div>
        </div>
    </header>

    {{-- Cream Action & Period Filter Bar --}}
    <section aria-label="Filter periode dan aksi cepat" class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-3.5 sm:p-4 f7-shadow-card flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter periode metrik">
            @foreach ([
                '7d' => '7 Hari',
                '30d' => '30 Hari',
                'month' => 'Bulan Ini',
                'all' => 'Semua',
            ] as $key => $label)
                <button
                    type="button"
                    wire:click="setPeriod('{{ $key }}')"
                    class="min-h-11 px-4 text-xs whitespace-nowrap {{ $period === $key ? 'f7-btn-gold' : 'f7-bounce rounded-full bg-[var(--f7-card)] border-2 border-[var(--f7-border)] font-bold text-[var(--f7-muted)] hover:border-[var(--f7-teal)] hover:text-[var(--f7-teal-ink)]' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button
                type="button"
                wire:click="$refresh"
                wire:loading.attr="disabled"
                class="f7-btn-teal min-h-11 px-4 text-xs whitespace-nowrap"
            >
                <span wire:loading.remove wire:target="$refresh">Muat Ulang</span>
                <span wire:loading wire:target="$refresh">Memuat...</span>
            </button>
            <a href="{{ route('admin.users') }}" class="f7-btn-teal min-h-11 px-4 text-xs whitespace-nowrap">
                Pengguna
            </a>
            <a href="{{ route('admin.plans') }}" class="f7-btn-gold min-h-11 px-5 text-xs whitespace-nowrap">
                Kelola Paket
            </a>
        </div>
    </section>

    @if ($actionMessage)
        <div class="f7-card f7-card-teal p-4 flex items-center justify-between gap-3 text-sm font-semibold text-[var(--f7-ink)]" role="status">
            <span>{{ $actionMessage }}</span>
            <button type="button" wire:click="$set('actionMessage', '')" class="f7-btn-teal min-h-9 px-3 text-xs shrink-0">Tutup</button>
        </div>
    @endif

    {{-- Operational Health & Alerts Card --}}
    @php
        $hasOperationalAlert = $overduePurgeCount > 0 || $failedJobsCount > 0;
    @endphp
    <section aria-label="Status operasional sistem" class="f7-card {{ $hasOperationalAlert ? 'f7-card-coral' : 'f7-card-teal' }} p-4 sm:p-5">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2.5 text-xs">
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] font-bold">
                    <span class="text-[var(--f7-muted)]">Queue:</span>
                    <span class="font-mono {{ $queuedJobsCount > 0 ? 'text-[var(--f7-coral-ink)]' : 'text-[var(--f7-teal-ink)]' }}">{{ $queuedJobsCount }} job</span>
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] font-bold">
                    <span class="text-[var(--f7-muted)]">Job Gagal:</span>
                    <span class="font-mono {{ $failedJobsCount > 0 ? 'text-[var(--f7-coral-ink)]' : 'text-[var(--f7-ink)]' }}">{{ $failedJobsCount }}</span>
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] font-bold">
                    <span class="text-[var(--f7-muted)]">Zero-Retention Tertunda:</span>
                    <span class="font-mono {{ $overduePurgeCount > 0 ? 'text-[var(--f7-coral-ink)]' : 'text-[var(--f7-success-ink)]' }}">{{ $overduePurgeCount }} naskah</span>
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] font-bold">
                    <span class="text-[var(--f7-muted)]">SumoPod API:</span>
                    <span class="{{ $sumopodConfigured ? 'text-[var(--f7-success-ink)]' : 'text-[var(--f7-coral-ink)]' }}">{{ $sumopodConfigured ? 'Siap' : 'Belum diisi' }}</span>
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] font-bold">
                    <span class="text-[var(--f7-muted)]">Midtrans ({{ $midtransMode }}):</span>
                    <span class="{{ $midtransConfigured ? 'text-[var(--f7-success-ink)]' : 'text-[var(--f7-coral-ink)]' }}">{{ $midtransConfigured ? 'Siap' : 'Placeholder' }}</span>
                </span>
                @if (config('database.default') === 'sqlite')
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] font-bold">
                        <span class="text-[var(--f7-muted)]">SQLite WAL:</span>
                        <span class="font-mono {{ $sqliteWalEnabled ? 'text-[var(--f7-success-ink)]' : 'text-[var(--f7-coral-ink)]' }}">{{ $sqliteWalEnabled ? 'ON' : 'OFF' }}</span>
                    </span>
                @endif
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] font-bold">
                    <span class="text-[var(--f7-muted)]">Mode Pipeline:</span>
                    <span class="font-mono text-[var(--f7-teal-ink)]">{{ $pipelineMode === 'step_by_step' ? 'Step-by-Step' : 'Queue' }}</span>
                </span>
            </div>

            @if ($overduePurgeCount > 0)
                <button
                    type="button"
                    wire:click="runPurgeNow"
                    wire:loading.attr="disabled"
                    class="f7-btn-coral min-h-11 px-5 text-xs whitespace-nowrap shrink-0"
                >
                    <span wire:loading.remove wire:target="runPurgeNow">Jalankan Purge Sekarang ({{ $overduePurgeCount }})</span>
                    <span wire:loading wire:target="runPurgeNow">Membersihkan...</span>
                </button>
            @endif
        </div>
    </section>

    {{-- 4 Signature Flip7 KPI Cards --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5" aria-label="Indikator kinerja utama">
        <article class="f7-card f7-card-gold p-5 flex flex-col justify-between">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-wider text-[var(--f7-muted)]">Pendapatan Kotor ({{ $periodLabel }})</p>
                <p class="mt-2.5 font-mono text-2xl sm:text-[1.75rem] font-extrabold text-[var(--f7-ink)] tracking-tight leading-none">
                    Rp{{ number_format($revenuePeriod, 0, ',', '.') }}
                </p>
            </div>
            <div class="mt-4 pt-3 border-t-2 border-dashed border-[var(--f7-dashed)] flex items-center justify-between gap-2 text-xs font-semibold text-[var(--f7-muted)]">
                <span>AOV <strong class="font-mono text-[var(--f7-ink)]">Rp{{ number_format($averageOrderValue, 0, ',', '.') }}</strong></span>
                <span class="rounded-full bg-[#FFD23F] text-[#2C3E50] px-2.5 py-0.5 font-mono font-extrabold">{{ $paidCountPeriod }} lunas</span>
            </div>
        </article>

        <article class="f7-card f7-card-teal p-5 flex flex-col justify-between">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-wider text-[var(--f7-muted)]">Konversi Transaksi</p>
                <p class="mt-2.5 font-mono text-2xl sm:text-[1.75rem] font-extrabold text-[var(--f7-teal-ink)] tracking-tight leading-none">
                    {{ $conversionRate !== null ? $conversionRate.'%' : '-' }}
                </p>
            </div>
            <div class="mt-4 pt-3 border-t-2 border-dashed border-[var(--f7-dashed)] flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                <span class="rounded-full px-2 py-0.5 bg-[var(--f7-primary-bg)] text-[var(--f7-success-ink)] font-mono">Lunas {{ $paidCountPeriod }}</span>
                <span class="rounded-full px-2 py-0.5 bg-[var(--f7-cream)] text-[var(--f7-ink)] font-mono">Pending {{ $pendingCountPeriod }}</span>
                <span class="rounded-full px-2 py-0.5 bg-[var(--f7-cream)] text-[var(--f7-coral-ink)] font-mono">Gagal {{ $failedCountPeriod }}</span>
            </div>
        </article>

        <article class="f7-card f7-card-sky p-5 flex flex-col justify-between">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-wider text-[var(--f7-muted)]">Pengguna Aktif &amp; Baru</p>
                <p class="mt-2.5 font-mono text-2xl sm:text-[1.75rem] font-extrabold text-[var(--f7-sky-ink)] tracking-tight leading-none">
                    {{ $activeUsersCount }} <span class="font-sans text-sm font-bold text-[var(--f7-muted)]">/ {{ $totalUsersCount }}</span>
                </p>
            </div>
            <div class="mt-4 pt-3 border-t-2 border-dashed border-[var(--f7-dashed)] flex items-center justify-between gap-2 text-xs font-semibold text-[var(--f7-muted)]">
                <span>Baru <strong class="font-mono text-[var(--f7-ink)]">+{{ $newUsersPeriod }}</strong></span>
                <span>Kredit <strong class="font-mono text-[var(--f7-teal-ink)]">{{ number_format($outstandingSubscriberCredits, 0, ',', '.') }}</strong></span>
            </div>
        </article>

        <article class="f7-card {{ $failedSessionsPeriod > 0 ? 'f7-card-coral' : 'f7-card-teal' }} p-5 flex flex-col justify-between">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-wider text-[var(--f7-muted)]">Audit Forensik Selesai</p>
                <p class="mt-2.5 font-mono text-2xl sm:text-[1.75rem] font-extrabold {{ $failedSessionsPeriod > 0 ? 'text-[var(--f7-coral-ink)]' : 'text-[var(--f7-teal-ink)]' }} tracking-tight leading-none">
                    {{ $auditedCountPeriod }} <span class="font-sans text-sm font-bold text-[var(--f7-muted)]">({{ $processingCount }} proses)</span>
                </p>
            </div>
            <div class="mt-4 pt-3 border-t-2 border-dashed border-[var(--f7-dashed)] flex items-center justify-between gap-2 text-xs font-semibold text-[var(--f7-muted)]">
                <span>Sukses <strong class="font-mono text-[var(--f7-ink)]">{{ $auditSuccessRate !== null ? $auditSuccessRate.'%' : '-' }}</strong></span>
                <span>Temuan <strong class="font-mono text-[var(--f7-ink)]">{{ number_format($totalFindingsCount, 0, ',', '.') }}</strong></span>
            </div>
        </article>
    </section>

    {{-- Unit Economics & LLM Token Telemetry --}}
    <section aria-label="Unit economics dan telemetri AI" class="f7-card f7-card-gold p-5 sm:p-6 space-y-4">
        <div class="f7-section-title flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-extrabold">Unit Economics &amp; Telemetri AI ({{ $periodLabel }})</h2>
            <span class="rounded-full px-3 py-1 bg-[var(--f7-cream)] border border-[var(--f7-border)] font-mono text-xs font-bold text-[var(--f7-muted)]">
                Estimasi kurs Rp{{ number_format((int) config('bestari.usd_to_idr', 16000), 0, ',', '.') }}/USD
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-4">
                <p class="text-xs font-extrabold uppercase tracking-wider text-[var(--f7-muted)]">Total Token</p>
                <p class="mt-1.5 font-mono text-xl font-extrabold text-[var(--f7-ink)]">{{ number_format($totalTokensPeriod, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-4">
                <p class="text-xs font-extrabold uppercase tracking-wider text-[var(--f7-muted)]">Estimasi Biaya LLM</p>
                <p class="mt-1.5 font-mono text-xl font-extrabold text-[var(--f7-coral-ink)]">Rp{{ number_format($totalLlmCostIdrPeriod, 0, ',', '.') }}</p>
                <p class="text-[11px] font-mono font-bold text-[var(--f7-muted)] mt-0.5">${{ number_format($totalLlmCostUsdPeriod, 4, '.', ',') }}</p>
            </div>
            <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-4">
                <p class="text-xs font-extrabold uppercase tracking-wider text-[var(--f7-muted)]">Estimasi Margin Kotor</p>
                <p class="mt-1.5 font-mono text-xl font-extrabold {{ $grossMarginIdrPeriod >= 0 ? 'text-[var(--f7-success-ink)]' : 'text-[var(--f7-coral-ink)]' }}">
                    {{ $grossMarginIdrPeriod < 0 ? '-' : '' }}Rp{{ number_format(abs($grossMarginIdrPeriod), 0, ',', '.') }}
                </p>
            </div>
            <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-4">
                <p class="text-xs font-extrabold uppercase tracking-wider text-[var(--f7-muted)]">Rata-rata Durasi Tahap</p>
                <p class="mt-1.5 font-mono text-xl font-extrabold text-[var(--f7-teal-ink)]">{{ number_format($avgStageDurationMs / 1000, 2, ',', '.') }} dtk</p>
            </div>
        </div>
    </section>

    {{-- Asymmetric Analytics Row: Journal Tier & Decisions (7) + Plan Leaderboard (5) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        <section class="lg:col-span-7 f7-card f7-card-teal p-5 sm:p-6 flex flex-col justify-between space-y-6">
            <div class="f7-section-title flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-extrabold">Distribusi Audit &amp; Keputusan</h2>
                <span class="rounded-full px-3 py-1 bg-[var(--f7-cream)] border border-[var(--f7-border)] font-mono text-xs font-bold text-[var(--f7-ink)]">
                    Zero-Retention: {{ $purgedSessionsCount }} / {{ $totalCompletedOrFailedCount }}
                </span>
            </div>

            <div class="space-y-3.5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-[var(--f7-muted)]">Proporsi Target Jurnal</p>
                @foreach ($tierBreakdown as $tier)
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs font-bold">
                            <span class="text-[var(--f7-ink)]">{{ $tier['label'] }}</span>
                            <span class="font-mono text-[var(--f7-muted)]">{{ $tier['count'] }} sesi ({{ $tier['percent'] }}%)</span>
                        </div>
                        <div class="f7-progress-track">
                            <div class="f7-progress-fill" style="width: {{ $tier['percent'] }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-4 border-t-2 border-dashed border-[var(--f7-dashed)]">
                <p class="text-xs font-extrabold uppercase tracking-wider text-[var(--f7-muted)] mb-3">Rekomendasi Keputusan Akhir</p>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @foreach ($recommendationBreakdown as $rec)
                        <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-3.5 text-center">
                            <p class="text-xs font-bold text-[var(--f7-muted)]">{{ $rec['label'] }}</p>
                            <p class="mt-1 font-mono text-2xl font-extrabold {{ $rec['key'] === 'accept' ? 'text-[var(--f7-success-ink)]' : ($rec['key'] === 'reject' ? 'text-[var(--f7-coral-ink)]' : 'text-[var(--f7-ink)]') }}">
                                {{ $rec['count'] }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="lg:col-span-5 f7-card f7-card-gold p-5 sm:p-6 flex flex-col space-y-4">
            <div class="f7-section-title flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-extrabold">Performa Paket</h2>
                    <p class="text-xs font-semibold text-[var(--f7-muted)] mt-0.5">{{ $activeSubscribersWithPlan }} subscriber dengan paket aktif</p>
                </div>
                <a href="{{ route('admin.plans') }}" class="f7-btn-teal min-h-9 px-3 text-xs whitespace-nowrap">Atur</a>
            </div>

            @if ($planPerformance->isEmpty())
                <div class="p-6 text-center text-sm font-medium text-[var(--f7-muted)]">Belum ada paket berlangganan.</div>
            @else
                <div class="space-y-3">
                    @foreach ($planPerformance as $index => $plan)
                        @php
                            $rank = $index + 1;
                            $rankClass = match ($rank) {
                                1 => 'f7-rank-1',
                                2 => 'f7-rank-2',
                                3 => 'f7-rank-3',
                                default => 'f7-rank-other',
                            };
                        @endphp
                        <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-3.5 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="f7-rank-badge {{ $rankClass }}" aria-label="Peringkat {{ $rank }}">{{ $rank }}</span>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-extrabold text-sm text-[var(--f7-ink)] truncate">{{ $plan->name }}</span>
                                        @if (! $plan->is_active)
                                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full border border-[var(--f7-border)] text-[var(--f7-muted)] shrink-0">Nonaktif</span>
                                        @endif
                                    </div>
                                    <p class="font-mono text-xs text-[var(--f7-muted)] mt-0.5">
                                        {{ $plan->formattedPrice() }} | {{ $plan->credits_included }} kredit
                                    </p>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="font-mono text-sm font-extrabold text-[var(--f7-teal-ink)]">
                                    Rp{{ number_format((int) ($plan->paid_revenue ?? 0), 0, ',', '.') }}
                                </p>
                                <p class="text-[11px] font-mono font-bold text-[var(--f7-muted)]">{{ (int) $plan->paid_count }} lunas</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    {{-- Recent Transactions & Audit Sessions --}}
    <div class="grid grid-cols-1 gap-6">
        <section class="f7-card f7-card-teal p-5 sm:p-6 space-y-4">
            <div class="f7-section-title flex items-center justify-between gap-2">
                <h2 class="text-lg font-extrabold">10 Transaksi Midtrans Terbaru</h2>
                <a href="{{ route('admin.transactions') }}" class="f7-btn-teal min-h-9 px-3.5 text-xs whitespace-nowrap">Lihat Log Lengkap</a>
            </div>

            @if ($recentTransactions->isEmpty())
                <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-dashed border-[var(--f7-dashed)] p-8 text-center text-sm font-semibold text-[var(--f7-muted)]">
                    Belum ada transaksi yang tercatat.
                </div>
            @else
                <div class="overflow-x-auto rounded-2xl border-2 border-[var(--f7-border)]">
                    <table class="w-full text-left border-collapse min-w-[720px] text-sm">
                        <thead>
                            <tr class="bg-[var(--f7-cream)] border-b-2 border-[var(--f7-border)] text-xs font-extrabold text-[var(--f7-ink)] uppercase tracking-wide">
                                <th class="py-3 px-4">Order ID</th>
                                <th class="py-3 px-4">Pengguna</th>
                                <th class="py-3 px-4">Paket</th>
                                <th class="py-3 px-4">Metode</th>
                                <th class="py-3 px-4">Nominal</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Waktu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--f7-border)]">
                            @foreach ($recentTransactions as $tx)
                                <tr class="hover:bg-[var(--f7-primary-bg)]/60 transition-colors">
                                    <td class="py-3 px-4 font-mono text-xs font-bold text-[var(--f7-ink)]">{{ $tx->order_id }}</td>
                                    <td class="py-3 px-4">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span
                                                class="w-7 h-7 rounded-full text-white text-[11px] font-extrabold inline-flex items-center justify-center shrink-0"
                                                style="background-color: {{ $this->avatarColor($tx->user_id) }}"
                                                aria-hidden="true"
                                            >
                                                {{ $tx->user?->initials() ?? '?' }}
                                            </span>
                                            <span class="text-xs font-semibold text-[var(--f7-ink)] truncate max-w-[170px]">{{ $tx->user?->email ?? '-' }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-xs font-semibold text-[var(--f7-ink)]">{{ $tx->subscriptionPlan?->name ?? '-' }}</td>
                                    <td class="py-3 px-4 text-xs font-mono uppercase text-[var(--f7-muted)]">{{ $tx->payment_type ?? '-' }}</td>
                                    <td class="py-3 px-4 font-mono text-xs font-extrabold text-[var(--f7-ink)]">{{ $tx->formattedAmount() }}</td>
                                    <td class="py-3 px-4">
                                        @php
                                            $txBadge = match ($tx->status) {
                                                'paid' => 'bg-[var(--f7-primary-bg)] text-[var(--f7-success-ink)] border-[var(--f7-success)]',
                                                'pending' => 'bg-[#FFE47A]/50 text-[#2C3E50] border-[#E6B800] dark:bg-[#FFD23F]/20 dark:text-[#FFE47A]',
                                                default => 'bg-[#FFE8E1] text-[var(--f7-coral-ink)] border-[var(--f7-coral)] dark:bg-[#EF6C4A]/20',
                                            };
                                        @endphp
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full border-2 text-[11px] font-extrabold uppercase whitespace-nowrap {{ $txBadge }}">
                                            {{ $tx->status }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right text-xs font-mono text-[var(--f7-muted)] whitespace-nowrap">
                                        {{ $tx->created_at->format('d/m/Y H:i') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="f7-card f7-card-sky p-5 sm:p-6 space-y-4">
            <div class="f7-section-title flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-lg font-extrabold">10 Sesi Audit Terbaru</h2>
                <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filter status sesi audit">
                    @foreach ([
                        'all' => 'Semua',
                        'completed' => 'Selesai',
                        'processing' => 'Proses',
                        'failed' => 'Gagal',
                    ] as $fKey => $fLabel)
                        <button
                            type="button"
                            wire:click="setSessionStatusFilter('{{ $fKey }}')"
                            class="min-h-9 px-3.5 text-xs whitespace-nowrap {{ $sessionStatusFilter === $fKey ? 'f7-btn-gold' : 'f7-bounce rounded-full bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] font-bold text-[var(--f7-muted)] hover:border-[var(--f7-teal)] hover:text-[var(--f7-teal-ink)]' }}"
                        >
                            {{ $fLabel }}
                        </button>
                    @endforeach
                </div>
            </div>

            @if ($recentSessions->isEmpty())
                <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-dashed border-[var(--f7-dashed)] p-8 text-center text-sm font-semibold text-[var(--f7-muted)]">
                    Tidak ada sesi audit yang cocok dengan filter aktif.
                </div>
            @else
                <div class="overflow-x-auto rounded-2xl border-2 border-[var(--f7-border)]">
                    <table class="w-full text-left border-collapse min-w-[780px] text-sm">
                        <thead>
                            <tr class="bg-[var(--f7-cream)] border-b-2 border-[var(--f7-border)] text-xs font-extrabold text-[var(--f7-ink)] uppercase tracking-wide">
                                <th class="py-3 px-4">Kode Naskah</th>
                                <th class="py-3 px-4">Reviewer</th>
                                <th class="py-3 px-4">Target &amp; Disiplin</th>
                                <th class="py-3 px-4">Progres</th>
                                <th class="py-3 px-4">Rekomendasi</th>
                                <th class="py-3 px-4 text-right">Zero-Retention</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--f7-border)]">
                            @foreach ($recentSessions as $session)
                                <tr class="hover:bg-[var(--f7-primary-bg)]/60 transition-colors">
                                    <td class="py-3 px-4">
                                        <span class="font-mono text-xs font-extrabold text-[var(--f7-ink)] whitespace-nowrap">{{ $session->manuscript_code }}</span>
                                        <div class="text-[11px] font-mono text-[var(--f7-muted)] whitespace-nowrap">{{ $session->created_at->format('d/m/Y H:i') }}</div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span
                                                class="w-7 h-7 rounded-full text-white text-[11px] font-extrabold inline-flex items-center justify-center shrink-0"
                                                style="background-color: {{ $this->avatarColor($session->user_id) }}"
                                                aria-hidden="true"
                                            >
                                                {{ $session->user?->initials() ?? '?' }}
                                            </span>
                                            <span class="text-xs font-semibold text-[var(--f7-ink)] truncate max-w-[170px]">{{ $session->user?->email ?? '-' }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="text-xs font-extrabold text-[var(--f7-ink)]">{{ $session->tierLabel() }}</span>
                                        <div class="text-xs text-[var(--f7-muted)] truncate max-w-[180px]">{{ $session->discipline }}</div>
                                    </td>
                                    <td class="py-3 px-4">
                                        @php
                                            $sBadge = match ($session->status) {
                                                'completed' => 'bg-[var(--f7-primary-bg)] text-[var(--f7-success-ink)] border-[var(--f7-success)]',
                                                'failed' => 'bg-[#FFE8E1] text-[var(--f7-coral-ink)] border-[var(--f7-coral)] dark:bg-[#EF6C4A]/20',
                                                default => 'bg-[#FFE47A]/50 text-[#2C3E50] border-[#E6B800] dark:bg-[#FFD23F]/20 dark:text-[#FFE47A]',
                                            };
                                        @endphp
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full border-2 text-[11px] font-extrabold whitespace-nowrap {{ $sBadge }}">
                                            {{ ucfirst($session->status) }} ({{ $session->progress_percentage }}%)
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-xs font-bold text-[var(--f7-ink)]">
                                        {{ $session->final_recommendation ? $session->recommendationLabel() : '-' }}
                                    </td>
                                    <td class="py-3 px-4 text-right text-xs">
                                        @if ($session->isPurged())
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-[var(--f7-primary-bg)] text-[var(--f7-success-ink)] font-extrabold">Di-purge</span>
                                        @elseif ($session->purge_at && $session->purge_at->isPast() && in_array($session->status, ['completed', 'failed'], true))
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-[#FFE8E1] text-[var(--f7-coral-ink)] font-extrabold">Lewat jadwal</span>
                                        @elseif ($session->purge_at)
                                            <span class="text-[var(--f7-muted)] font-mono font-semibold">{{ $session->purge_at->format('d/m/Y') }}</span>
                                        @else
                                            <span class="text-[var(--f7-muted)] font-medium">Manual</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</div>
