<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="font-serif text-3xl font-semibold text-ink">Preset Rubrik Jurnal Sistem</h1>
            <p class="mt-1 text-sm text-ink-muted">Kelola template rubrik standar SINTA dan Scopus yang tersedia untuk seluruh subscriber.</p>
        </div>
        <button type="button" wire:click="openCreateModal" class="inline-flex items-center justify-center min-h-11 px-5 rounded-md bg-navy-core text-navy-ink text-sm font-semibold hover:opacity-90 shrink-0">
            + Tambah Preset Rubrik
        </button>
    </div>

    @if ($feedbackMessage)
        <div class="p-4 rounded-md border border-emerald-core/40 bg-surface-muted text-sm text-ink" role="status">
            {{ $feedbackMessage }}
        </div>
    @endif

    @if ($rubrics->isEmpty())
        <div class="bg-surface border border-line rounded-lg p-8 text-center text-sm text-ink-muted">
            Belum ada preset rubrik sistem.
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            @foreach ($rubrics as $rubric)
                <article class="bg-surface border border-line rounded-lg p-5 flex flex-col">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-serif text-xl font-semibold text-ink">{{ $rubric->name }}</h2>
                            <p class="font-mono text-xs text-ink-muted mt-1">{{ $rubric->tier_category }} | {{ $rubric->discipline }}</p>
                        </div>
                        <span class="text-xs font-mono px-2 py-0.5 rounded border border-line text-ink-muted shrink-0">
                            {{ count($rubric->criteria_schema ?? []) }} kriteria
                        </span>
                    </div>

                    <ul class="mt-4 space-y-1.5 text-sm text-ink-muted flex-1">
                        @foreach (($rubric->criteria_schema ?? []) as $item)
                            <li>{{ $item['label'] ?? '-' }} (maks {{ $item['max_score'] ?? 5 }}, bobot {{ $item['weight'] ?? 0 }}%)</li>
                        @endforeach
                    </ul>

                    <div class="mt-5 pt-4 border-t border-line flex items-center gap-2">
                        <button type="button" wire:click="openEditModal({{ $rubric->id }})" class="min-h-10 px-3 rounded-md border border-line text-xs font-semibold text-ink hover:bg-surface-muted">
                            Edit Preset
                        </button>
                        <button type="button" wire:click="deleteRubric({{ $rubric->id }})" wire:confirm="Hapus preset rubrik sistem ini?" class="min-h-10 px-3 rounded-md border border-line text-xs font-medium text-red-700 dark:text-red-300 hover:bg-surface-muted">
                            Hapus
                        </button>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    @if ($showModal)
        <div
            class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-labelledby="sys-rubric-title"
            @keydown.escape.window="$wire.closeModal()"
        >
            <div class="bg-surface border border-line rounded-lg max-w-2xl w-full p-6 my-8 max-h-[90vh] overflow-y-auto">
                <h2 id="sys-rubric-title" class="font-serif text-2xl font-semibold text-ink">
                    {{ $editingId ? 'Edit Preset Rubrik Sistem' : 'Tambah Preset Rubrik Sistem' }}
                </h2>

                <form wire:submit="save" class="mt-5 space-y-4">
                    <div>
                        <label for="sys-rubric-name" class="block text-sm font-medium text-ink mb-1">Nama Preset Rubrik</label>
                        <input id="sys-rubric-name" type="text" wire:model="name" class="w-full min-h-11 px-3 rounded-md border border-line bg-paper text-sm text-ink">
                        @error('name') <p class="text-xs text-red-700 dark:text-red-300 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="sys-rubric-tier" class="block text-sm font-medium text-ink mb-1">Kategori Tier</label>
                            <select id="sys-rubric-tier" wire:model="tier_category" class="w-full min-h-11 px-3 rounded-md border border-line bg-paper text-sm text-ink">
                                <option value="sinta_1_2">SINTA 1-2</option>
                                <option value="sinta_3_6">SINTA 3-6</option>
                                <option value="scopus_q1_q2">Scopus Q1-Q2</option>
                                <option value="scopus_q3_q4">Scopus Q3-Q4</option>
                            </select>
                        </div>
                        <div>
                            <label for="sys-rubric-discipline" class="block text-sm font-medium text-ink mb-1">Disiplin Ilmu</label>
                            <input id="sys-rubric-discipline" type="text" wire:model="discipline" class="w-full min-h-11 px-3 rounded-md border border-line bg-paper text-sm text-ink">
                        </div>
                    </div>

                    <div class="space-y-3 pt-2">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-semibold text-ink">Kriteria Evaluasi</span>
                            <button type="button" wire:click="addCriterion" class="min-h-9 px-3 rounded border border-line text-xs font-semibold text-navy-core hover:bg-surface-muted">
                                + Tambah Kriteria
                            </button>
                        </div>
                        @foreach ($criteria as $index => $criterion)
                            <div class="p-3.5 rounded-md border border-line bg-paper space-y-2.5" wire:key="sys-crit-{{ $index }}">
                                <div class="flex items-center justify-between">
                                    <span class="font-mono text-xs text-ink-muted">Kriteria {{ $index + 1 }}</span>
                                    @if (count($criteria) > 1)
                                        <button type="button" wire:click="removeCriterion({{ $index }})" class="text-xs text-red-700 dark:text-red-300 hover:underline min-h-8 px-2">Hapus</button>
                                    @endif
                                </div>
                                <input type="text" wire:model="criteria.{{ $index }}.label" placeholder="Label kriteria" aria-label="Label kriteria {{ $index + 1 }}" class="w-full min-h-10 px-3 rounded-md border border-line bg-surface text-sm text-ink">
                                <textarea rows="2" wire:model="criteria.{{ $index }}.description" placeholder="Deskripsi indikator penilaian" aria-label="Deskripsi kriteria {{ $index + 1 }}" class="w-full p-2.5 rounded-md border border-line bg-surface text-sm text-ink"></textarea>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs text-ink-muted mb-1">Skor Maks</label>
                                        <input type="number" min="1" max="100" wire:model="criteria.{{ $index }}.max_score" class="w-full min-h-10 px-3 rounded-md border border-line bg-surface text-sm text-ink">
                                    </div>
                                    <div>
                                        <label class="block text-xs text-ink-muted mb-1">Bobot (%)</label>
                                        <input type="number" min="1" max="100" wire:model="criteria.{{ $index }}.weight" class="w-full min-h-10 px-3 rounded-md border border-line bg-surface text-sm text-ink">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-4 border-t border-line flex justify-end gap-3">
                        <button type="button" wire:click="closeModal" class="min-h-11 px-4 rounded-md border border-line text-sm font-medium text-ink">Batal</button>
                        <button type="submit" class="min-h-11 px-5 rounded-md bg-navy-core text-navy-ink text-sm font-semibold">Simpan Preset</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
