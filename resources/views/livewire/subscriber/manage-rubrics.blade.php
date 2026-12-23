<div class="space-y-6">
    {{-- Flip7 Teal Gradient Header Banner --}}
    <header class="rounded-3xl bg-gradient-to-r from-[#177873] via-[#1E8C86] to-[#2BA8A2] p-5 sm:p-7 text-white f7-shadow-teal">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div class="space-y-2.5">
                <div class="ml-2.5">
                    <span class="f7-ribbon">Rubrik OJS</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-wide text-white leading-tight">
                    Rubrik Evaluasi OJS
                </h1>
                <p class="text-sm font-medium text-white/90 max-w-xl">
                    Gunakan preset jurnal standar atau susun rubrik penilaian pribadi sesuai pedoman jurnal tempat Anda bertugas.
                </p>
            </div>
            <button type="button" wire:click="openCreateModal" class="f7-btn-gold min-h-12 px-6 text-sm whitespace-nowrap shrink-0">
                Buat Rubrik Pribadi
            </button>
        </div>
    </header>

    @if ($feedbackMessage)
        <div class="f7-card f7-card-teal p-4 text-sm font-semibold text-[var(--f7-ink)]" role="status">
            {{ $feedbackMessage }}
        </div>
    @endif

    <section class="space-y-4">
        <h2 class="f7-section-title text-xl font-extrabold">Rubrik Pribadi Saya</h2>
        @if ($personalRubrics->isEmpty())
            <div class="f7-card f7-card-teal p-8 text-center text-sm font-semibold text-[var(--f7-muted)]">
                Anda belum membuat rubrik pribadi. Buat rubrik baru atau duplikasi dari preset sistem di bawah.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-stretch">
                @foreach ($personalRubrics as $rubric)
                    <article class="f7-card f7-card-teal p-5 flex flex-col">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="text-lg font-extrabold text-[var(--f7-ink)]">{{ $rubric->name }}</h3>
                                <p class="font-mono text-xs font-bold text-[var(--f7-muted)] mt-1">{{ strtoupper(str_replace('_', ' ', $rubric->tier_category)) }} | {{ $rubric->discipline }}</p>
                            </div>
                            <span class="rounded-full bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] text-xs font-extrabold px-2.5 py-0.5 text-[var(--f7-ink)] shrink-0">
                                {{ count($rubric->criteria_schema ?? []) }} kriteria
                            </span>
                        </div>
                        <ul class="mt-4 space-y-1.5 text-sm font-medium text-[var(--f7-muted)] flex-1">
                            @foreach (($rubric->criteria_schema ?? []) as $item)
                                <li>{{ $item['label'] ?? '-' }} (maks {{ $item['max_score'] ?? 5 }}, bobot {{ $item['weight'] ?? 0 }}%)</li>
                            @endforeach
                        </ul>
                        <div class="mt-5 pt-4 border-t-2 border-dashed border-[var(--f7-dashed)] flex flex-wrap items-center gap-2">
                            <button type="button" wire:click="openEditModal({{ $rubric->id }})" class="f7-btn-teal min-h-10 px-4 text-xs">
                                Edit Rubrik
                            </button>
                            <button type="button" wire:click="deleteRubric({{ $rubric->id }})" wire:confirm="Hapus rubrik pribadi ini?" class="f7-bounce min-h-10 px-4 rounded-full bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] text-xs font-bold text-[var(--f7-coral-ink)] hover:border-[var(--f7-coral)]">
                                Hapus
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="space-y-4">
        <h2 class="f7-section-title text-xl font-extrabold">Preset Rubrik Sistem</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 items-stretch">
            @foreach ($systemRubrics as $preset)
                <article class="f7-card f7-card-gold p-5 flex flex-col">
                    <h3 class="text-lg font-extrabold text-[var(--f7-ink)]">{{ $preset->name }}</h3>
                    <p class="font-mono text-xs font-bold text-[var(--f7-muted)] mt-1">{{ strtoupper(str_replace('_', ' ', $preset->tier_category)) }}</p>
                    <ul class="mt-4 space-y-1.5 text-sm font-medium text-[var(--f7-muted)] flex-1">
                        @foreach (($preset->criteria_schema ?? []) as $item)
                            <li>{{ $item['label'] ?? '-' }} ({{ $item['weight'] ?? 0 }}%)</li>
                        @endforeach
                    </ul>
                    <button type="button" wire:click="duplicatePreset({{ $preset->id }})" class="mt-5 f7-btn-teal w-full min-h-10 px-4 text-xs">
                        Duplikasi ke Rubrik Pribadi
                    </button>
                </article>
            @endforeach
        </div>
    </section>

    @if ($showModal)
        <div
            class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-labelledby="rubric-modal-title"
            @keydown.escape.window="$wire.closeModal()"
        >
            <div class="f7-card f7-card-teal max-w-2xl w-full p-6 my-8 max-h-[90vh] overflow-y-auto space-y-5">
                <h2 id="rubric-modal-title" class="f7-section-title text-2xl font-extrabold">
                    {{ $editingId ? 'Edit Rubrik Pribadi' : 'Buat Rubrik Pribadi' }}
                </h2>

                <form wire:submit="save" class="space-y-4">
                    <div>
                        <label for="rubric-name" class="block text-sm font-bold text-[var(--f7-ink)] mb-1">Nama Rubrik</label>
                        <input id="rubric-name" type="text" wire:model="name" class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold">
                        @error('name') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="rubric-tier" class="block text-sm font-bold text-[var(--f7-ink)] mb-1">Kategori Jurnal</label>
                            <select id="rubric-tier" wire:model="tier_category" class="f7-input w-full min-h-11 px-3 text-sm font-semibold">
                                <option value="sinta_1_2">SINTA 1-2</option>
                                <option value="sinta_3_6">SINTA 3-6</option>
                                <option value="scopus_q1_q2">Scopus Q1-Q2</option>
                                <option value="scopus_q3_q4">Scopus Q3-Q4</option>
                            </select>
                        </div>
                        <div>
                            <label for="rubric-discipline" class="block text-sm font-bold text-[var(--f7-ink)] mb-1">Bidang Ilmu</label>
                            <input id="rubric-discipline" type="text" wire:model="discipline" placeholder="mis. general, teknik, pendidikan" class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold">
                        </div>
                    </div>

                    <div class="pt-2 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-extrabold text-[var(--f7-ink)]">Daftar Kriteria Penilaian</span>
                            <button type="button" wire:click="addCriterion" class="f7-btn-teal min-h-9 px-3.5 text-xs">
                                + Tambah Kriteria
                            </button>
                        </div>

                        @foreach ($criteria as $index => $criterion)
                            <div class="p-4 rounded-2xl border-2 border-[var(--f7-border)] bg-[var(--f7-cream)]/60 space-y-2.5" wire:key="criterion-{{ $index }}">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-xs font-bold text-[var(--f7-teal-ink)]">Kriteria {{ $index + 1 }}</span>
                                    @if (count($criteria) > 1)
                                        <button type="button" wire:click="removeCriterion({{ $index }})" class="text-xs font-bold text-[var(--f7-coral-ink)] hover:underline min-h-8 px-2">Hapus</button>
                                    @endif
                                </div>
                                <input type="text" wire:model="criteria.{{ $index }}.label" placeholder="Label kriteria" aria-label="Label kriteria {{ $index + 1 }}" class="f7-input w-full min-h-10 px-3 text-sm font-semibold">
                                <textarea wire:model="criteria.{{ $index }}.description" rows="2" placeholder="Deskripsi singkat indikator penilaian" aria-label="Deskripsi kriteria {{ $index + 1 }}" class="f7-input w-full p-2.5 text-sm"></textarea>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold text-[var(--f7-muted)] mb-1">Skor Maks</label>
                                        <input type="number" min="1" max="100" wire:model="criteria.{{ $index }}.max_score" class="f7-input w-full min-h-10 px-3 text-sm font-mono font-bold">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-[var(--f7-muted)] mb-1">Bobot (%)</label>
                                        <input type="number" min="1" max="100" wire:model="criteria.{{ $index }}.weight" class="f7-input w-full min-h-10 px-3 text-sm font-mono font-bold">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-4 border-t-2 border-dashed border-[var(--f7-dashed)] flex justify-end gap-3">
                        <button type="button" wire:click="closeModal" class="f7-btn-teal min-h-11 px-5 text-xs">
                            Batal
                        </button>
                        <button type="submit" class="f7-btn-gold min-h-11 px-6 text-xs">
                            Simpan Rubrik
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
