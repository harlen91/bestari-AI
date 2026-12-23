<div class="space-y-6">
    {{-- Flip7 Teal Gradient Header Banner --}}
    <header class="rounded-3xl bg-gradient-to-r from-[#177873] via-[#1E8C86] to-[#2BA8A2] p-5 sm:p-7 text-white f7-shadow-teal relative overflow-hidden">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative z-10">
            <div class="space-y-2 min-w-0">
                <div class="flex flex-wrap items-center gap-2 ml-1">
                    <span class="f7-ribbon">Batch Desk-Eval</span>
                    <span class="inline-flex px-2.5 py-0.5 rounded-full bg-black/25 border border-white/30 text-[11px] font-extrabold text-[#FFE47A] whitespace-nowrap">
                        0 Kredit / Deterministik
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-wide text-white leading-tight">
                    Skrining Massal Naskah OJS
                </h1>
                <p class="text-sm font-medium text-white/90 max-w-xl">
                    Unggah 1 hingga 10 naskah sekaligus untuk skrining awal cepat: kelengkapan IMRaD, rasio sitasi 2022-2026, sitasi yatim, dan rekomendasi Desk Reject vs Lanjut Peer-Review.
                </p>
            </div>
        </div>
    </header>

    @if ($feedbackMessage)
        <div class="f7-card f7-card-teal p-4 flex items-center justify-between gap-3 text-sm font-semibold text-[var(--f7-ink)]" role="status">
            <span>{{ $feedbackMessage }}</span>
            <button type="button" wire:click="$set('feedbackMessage', '')" class="f7-btn-teal min-h-9 px-3 text-xs shrink-0">Tutup</button>
        </div>
    @endif

    @if ($errorMessage)
        <div class="f7-card f7-card-coral p-4 text-sm font-semibold text-[var(--f7-coral-ink)]" role="alert">
            {{ $errorMessage }}
        </div>
    @endif

    <form wire:submit="runBatch" class="f7-card f7-card-teal p-5 sm:p-6 space-y-4">
        <div class="f7-section-title">
            <h2 class="text-lg font-extrabold">Unggah Batch Naskah (Maks 10 Berkas)</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="sm:col-span-2">
                <label for="batch-title" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Judul Batch Skrining</label>
                <input id="batch-title" type="text" wire:model="title" placeholder="Contoh: Edisi Vol. 8 No. 2 - Mei 2026" class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold">
                @error('title') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="batch-tier" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Target Tier</label>
                <select id="batch-tier" wire:model="target_tier" class="f7-input w-full min-h-11 px-3 text-sm font-semibold">
                    <option value="sinta_1_2">SINTA 1-2 (Ketat)</option>
                    <option value="sinta_3_6">SINTA 3-6</option>
                    <option value="scopus_q1_q2">Scopus Q1-Q2 (Ketat)</option>
                    <option value="scopus_q3_q4">Scopus Q3-Q4</option>
                </select>
            </div>

            <div>
                <label for="batch-discipline" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Disiplin Ilmu</label>
                <input id="batch-discipline" type="text" wire:model="discipline" placeholder="Contoh: Teknik Informatika" class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold">
                @error('discipline') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
            <div class="{{ $organizations->isNotEmpty() ? 'lg:col-span-8' : 'lg:col-span-12' }}">
                <label for="batch-files" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Berkas Naskah (.pdf / .docx, 1 sampai 10 berkas, maks 15 MB/berkas)</label>
                <input
                    id="batch-files"
                    type="file"
                    wire:model="manuscripts"
                    multiple
                    accept=".pdf,.docx"
                    class="f7-input block w-full p-2 text-sm font-medium file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-extrabold file:bg-[#FFD23F] file:text-[#2C3E50] hover:file:bg-[#FFE47A]"
                >
                <div wire:loading wire:target="manuscripts" class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1.5">
                    Mengunggah berkas sementara...
                </div>
                @if (! empty($manuscripts))
                    <p class="text-xs font-bold text-[var(--f7-teal-ink)] mt-1.5 font-mono">
                        {{ count($manuscripts) }} berkas siap diproses (Zero-Retention: tidak disimpan permanen).
                    </p>
                @endif
                @error('manuscripts') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                @error('manuscripts.*') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
            </div>

            @if ($organizations->isNotEmpty())
                <div class="lg:col-span-4">
                    <label for="batch-org" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Simpan ke Workspace</label>
                    <select id="batch-org" wire:model="organization_id" class="f7-input w-full min-h-11 px-3 text-sm font-semibold">
                        <option value="">Pribadi</option>
                        @foreach ($organizations as $org)
                            <option value="{{ $org->id }}">Tim: {{ $org->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        <div class="pt-3 border-t-2 border-dashed border-[var(--f7-dashed)] flex justify-end">
            <button type="submit" wire:loading.attr="disabled" wire:target="runBatch,manuscripts" class="f7-btn-gold min-h-11 px-6 text-xs whitespace-nowrap">
                <span wire:loading.remove wire:target="runBatch">Jalankan Skrining Massal</span>
                <span wire:loading wire:target="runBatch">Memindai naskah...</span>
            </button>
        </div>
    </form>

    @if ($batches->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Riwayat batch skrining">
            <span class="text-xs font-extrabold text-[var(--f7-muted)] mr-1">Batch Tersimpan:</span>
            @foreach ($batches as $batch)
                <button
                    type="button"
                    role="tab"
                    wire:click="selectBatch('{{ $batch->id }}')"
                    class="min-h-9 px-3.5 rounded-full text-xs font-bold whitespace-nowrap {{ $activeBatch?->id === $batch->id ? 'f7-nav-active' : 'f7-bounce bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] text-[var(--f7-muted)] hover:border-[var(--f7-teal)]' }}"
                >
                    {{ $batch->title }} ({{ $batch->total_manuscripts }})
                </button>
            @endforeach
        </div>
    @endif

    @if ($activeBatch)
        <section class="f7-card f7-card-sky p-5 sm:p-6 space-y-4">
            <div class="f7-section-title flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-extrabold">{{ $activeBatch->title }}</h2>
                    <p class="text-xs font-mono text-[var(--f7-muted)] mt-0.5">
                        {{ $activeBatch->tierLabel() }} | {{ $activeBatch->discipline }}
                        @if ($activeBatch->organization)
                            | Tim: {{ $activeBatch->organization->name }}
                        @endif
                    </p>
                </div>
                <a href="{{ route('reviews.batch.export-csv', $activeBatch) }}" class="f7-btn-gold min-h-10 px-4 text-xs whitespace-nowrap shrink-0">
                    Ekspor CSV
                </a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-3 text-center">
                    <p class="font-mono text-2xl font-extrabold text-[var(--f7-ink)]">{{ $activeBatch->total_manuscripts }}</p>
                    <p class="text-[11px] font-bold text-[var(--f7-muted)]">Total Naskah</p>
                </div>
                <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-3 text-center">
                    <p class="font-mono text-2xl font-extrabold text-[var(--f7-success-ink)]">{{ $activeBatch->proceed_count }}</p>
                    <p class="text-[11px] font-bold text-[var(--f7-muted)]">Lanjut Peer-Review</p>
                </div>
                <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-3 text-center">
                    <p class="font-mono text-2xl font-extrabold text-[var(--f7-teal-ink)]">{{ max(0, $activeBatch->total_manuscripts - $activeBatch->proceed_count - $activeBatch->desk_reject_count) }}</p>
                    <p class="text-[11px] font-bold text-[var(--f7-muted)]">Perbaiki Dulu</p>
                </div>
                <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-3 text-center">
                    <p class="font-mono text-2xl font-extrabold text-[var(--f7-coral-ink)]">{{ $activeBatch->desk_reject_count }}</p>
                    <p class="text-[11px] font-bold text-[var(--f7-muted)]">Desk Reject</p>
                </div>
            </div>

            <div class="overflow-x-auto rounded-2xl border-2 border-[var(--f7-border)]">
                <table class="w-full text-left border-collapse min-w-[740px] text-sm">
                    <thead>
                        <tr class="bg-[var(--f7-cream)] border-b-2 border-[var(--f7-border)] text-[11px] font-extrabold uppercase text-[var(--f7-ink)]">
                            <th class="py-3 px-3">Naskah</th>
                            <th class="py-3 px-3 text-center">IMRaD</th>
                            <th class="py-3 px-3 text-center">Kata</th>
                            <th class="py-3 px-3 text-center">Sitasi 22-26</th>
                            <th class="py-3 px-3 text-center">Yatim</th>
                            <th class="py-3 px-3">Rekomendasi</th>
                            <th class="py-3 px-3">Catatan Kritis</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--f7-border)]">
                        @foreach ($activeBatch->items as $item)
                            @php
                                $recBadge = match ($item->recommendation) {
                                    'proceed_peer_review' => 'bg-[var(--f7-primary-bg)] text-[var(--f7-success-ink)] border-[var(--f7-success)]',
                                    'desk_reject' => 'bg-[#FFE8E1] text-[var(--f7-coral-ink)] border-[var(--f7-coral)] dark:bg-[#EF6C4A]/20',
                                    default => 'bg-[#FFE47A]/50 text-[#2C3E50] border-[#E6B800] dark:bg-[#FFD23F]/20 dark:text-[#FFE47A]',
                                };
                            @endphp
                            <tr class="hover:bg-[var(--f7-primary-bg)]/50">
                                <td class="py-3 px-3">
                                    <div class="font-mono text-xs font-extrabold text-[var(--f7-ink)] whitespace-nowrap">{{ $item->manuscript_code }}</div>
                                    <div class="text-[11px] text-[var(--f7-muted)] truncate max-w-[180px]" title="{{ $item->original_filename }}">{{ $item->original_filename }}</div>
                                </td>
                                <td class="py-3 px-3 text-center font-mono text-xs font-extrabold text-[var(--f7-ink)]">{{ $item->imrad_score }}%</td>
                                <td class="py-3 px-3 text-center font-mono text-xs text-[var(--f7-ink)]">{{ number_format($item->word_count, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-center font-mono text-xs text-[var(--f7-ink)]">
                                    {{ $item->recent_ratio_percent }}%
                                    <div class="text-[10px] text-[var(--f7-muted)]">({{ $item->total_references }} ref)</div>
                                </td>
                                <td class="py-3 px-3 text-center font-mono text-xs {{ $item->orphan_citations_count > 0 ? 'font-extrabold text-[var(--f7-coral-ink)]' : 'text-[var(--f7-muted)]' }}">
                                    {{ $item->orphan_citations_count }}
                                </td>
                                <td class="py-3 px-3">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full border-2 text-[10px] font-extrabold whitespace-nowrap {{ $recBadge }}">
                                        {{ $item->recommendationLabel() }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-xs text-[var(--f7-muted)]">
                                    @if (! empty($item->critical_flags))
                                        <ul class="list-disc list-inside space-y-0.5">
                                            @foreach ($item->critical_flags as $flag)
                                                <li>{{ $flag }}</li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <span class="text-[var(--f7-success-ink)] font-semibold">Tidak ada bendera merah awal.</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
