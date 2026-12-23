<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="font-serif text-3xl font-semibold text-ink">Paket Berlangganan Dinamis</h1>
            <p class="mt-1 text-sm text-ink-muted">Perubahan harga, kuota, dan status aktif langsung tercermin di halaman Billing Subscriber.</p>
        </div>
        <button type="button" wire:click="openCreateModal" class="inline-flex items-center justify-center min-h-11 px-5 rounded-md bg-navy-core text-navy-ink text-sm font-semibold hover:opacity-90 shrink-0">
            + Tambah Paket Baru
        </button>
    </div>

    @if ($feedbackMessage)
        <div class="p-4 rounded-md border border-emerald-core/40 bg-surface-muted text-sm text-ink" role="status">
            {{ $feedbackMessage }}
        </div>
    @endif

    <section class="bg-surface border border-line rounded-lg overflow-hidden">
        @if ($plans->isEmpty())
            <div class="p-8 text-center text-sm text-ink-muted">Belum ada paket berlangganan terdaftar.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[760px] text-sm">
                    <thead>
                        <tr class="border-b border-line bg-surface-muted text-xs font-semibold text-ink-muted">
                            <th class="py-3 px-4">Urutan</th>
                            <th class="py-3 px-4">Paket &amp; Slug</th>
                            <th class="py-3 px-4">Tipe</th>
                            <th class="py-3 px-4">Harga (IDR)</th>
                            <th class="py-3 px-4">Kuota / Durasi</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($plans as $plan)
                            <tr>
                                <td class="py-3.5 px-4 font-mono text-xs text-ink-muted">{{ $plan->sort_order }}</td>
                                <td class="py-3.5 px-4">
                                    <div class="font-semibold text-ink">{{ $plan->name }}</div>
                                    <div class="font-mono text-xs text-ink-muted">{{ $plan->slug }}</div>
                                </td>
                                <td class="py-3.5 px-4 text-xs font-mono text-ink-muted">{{ $plan->billing_type }}</td>
                                <td class="py-3.5 px-4 font-mono font-semibold text-ink">{{ $plan->formattedPrice() }}</td>
                                <td class="py-3.5 px-4 text-ink">
                                    {{ $plan->credits_included }} kredit
                                    <div class="text-xs text-ink-muted">{{ $plan->durationLabel() }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="flex flex-wrap gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="toggleActive({{ $plan->id }})"
                                            class="min-h-8 px-2.5 rounded border text-xs font-semibold {{ $plan->is_active ? 'border-emerald-core text-emerald-core' : 'border-line text-ink-muted' }}"
                                        >
                                            {{ $plan->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="toggleFeatured({{ $plan->id }})"
                                            class="min-h-8 px-2.5 rounded border text-xs font-medium {{ $plan->is_featured ? 'border-ochre text-ochre' : 'border-line text-ink-muted' }}"
                                        >
                                            {{ $plan->is_featured ? 'Unggulan' : 'Standar' }}
                                        </button>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <button type="button" wire:click="openEditModal({{ $plan->id }})" class="min-h-10 px-3 rounded-md border border-line text-xs font-semibold text-ink hover:bg-surface-muted">
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($showModal)
        <div
            class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-labelledby="plan-modal-title"
            @keydown.escape.window="$wire.closeModal()"
        >
            <div class="bg-surface border border-line rounded-lg max-w-2xl w-full p-6 my-8 max-h-[90vh] overflow-y-auto">
                <h2 id="plan-modal-title" class="font-serif text-2xl font-semibold text-ink">
                    {{ $editingId ? 'Edit Paket Berlangganan' : 'Tambah Paket Berlangganan' }}
                </h2>

                <form wire:submit="save" class="mt-5 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="plan-name" class="block text-sm font-medium text-ink mb-1">Nama Paket</label>
                            <input id="plan-name" type="text" wire:model.live.debounce.300ms="name" class="w-full min-h-11 px-3 rounded-md border border-line bg-paper text-sm text-ink">
                            @error('name') <p class="text-xs text-red-700 dark:text-red-300 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="plan-slug" class="block text-sm font-medium text-ink mb-1">Slug Paket</label>
                            <input id="plan-slug" type="text" wire:model="slug" class="w-full min-h-11 px-3 rounded-md border border-line bg-paper text-sm font-mono text-ink">
                            @error('slug') <p class="text-xs text-red-700 dark:text-red-300 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="plan-desc" class="block text-sm font-medium text-ink mb-1">Deskripsi Singkat</label>
                        <textarea id="plan-desc" rows="2" wire:model="description" class="w-full p-2.5 rounded-md border border-line bg-paper text-sm text-ink"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="plan-billing" class="block text-sm font-medium text-ink mb-1">Tipe Penagihan</label>
                            <select id="plan-billing" wire:model.live="billing_type" class="w-full min-h-11 px-3 rounded-md border border-line bg-paper text-sm text-ink">
                                <option value="recurring_days">recurring_days</option>
                                <option value="topup_quota">topup_quota</option>
                            </select>
                        </div>
                        <div>
                            <label for="plan-price" class="block text-sm font-medium text-ink mb-1">Harga (IDR)</label>
                            <input id="plan-price" type="number" min="1000" step="1000" wire:model="price_idr" class="w-full min-h-11 px-3 rounded-md border border-line bg-paper text-sm font-mono text-ink">
                            @error('price_idr') <p class="text-xs text-red-700 dark:text-red-300 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="plan-credits" class="block text-sm font-medium text-ink mb-1">Kuota Kredit</label>
                            <input id="plan-credits" type="number" min="1" wire:model="credits_included" class="w-full min-h-11 px-3 rounded-md border border-line bg-paper text-sm font-mono text-ink">
                            @error('credits_included') <p class="text-xs text-red-700 dark:text-red-300 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="plan-duration" class="block text-sm font-medium text-ink mb-1">Masa Aktif (Hari)</label>
                            <input id="plan-duration" type="number" min="0" wire:model="duration_days" @disabled($billing_type === 'topup_quota') class="w-full min-h-11 px-3 rounded-md border border-line bg-paper text-sm font-mono text-ink">
                        </div>
                        <div>
                            <label for="plan-order" class="block text-sm font-medium text-ink mb-1">Urutan Tampil</label>
                            <input id="plan-order" type="number" min="0" wire:model="sort_order" class="w-full min-h-11 px-3 rounded-md border border-line bg-paper text-sm font-mono text-ink">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="plan-tiers" class="block text-sm font-medium text-ink mb-1">Akses Tier Jurnal</label>
                            <select id="plan-tiers" wire:model="allowed_tiers" class="w-full min-h-11 px-3 rounded-md border border-line bg-paper text-sm text-ink">
                                <option value="all">Semua (SINTA &amp; Scopus)</option>
                                <option value="sinta_only">Khusus SINTA</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-ink">Daftar Poin Fitur</span>
                            <button type="button" wire:click="addFeature" class="min-h-9 px-3 rounded border border-line text-xs font-semibold text-navy-core hover:bg-surface-muted">
                                + Tambah Poin
                            </button>
                        </div>
                        @foreach ($features_list as $index => $feature)
                            <div class="flex gap-2" wire:key="feature-row-{{ $index }}">
                                <input type="text" wire:model="features_list.{{ $index }}" aria-label="Poin fitur {{ $index + 1 }}" placeholder="Contoh: Ekspor laporan siap OJS (.docx)" class="flex-1 min-h-10 px-3 rounded-md border border-line bg-paper text-sm text-ink">
                                <button type="button" wire:click="removeFeature({{ $index }})" class="min-h-10 px-3 rounded-md border border-line text-xs text-red-700 dark:text-red-300 hover:bg-surface-muted">
                                    Hapus
                                </button>
                            </div>
                        @endforeach
                        @error('features_list') <p class="text-xs text-red-700 dark:text-red-300 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-wrap gap-6 pt-2">
                        <label class="inline-flex items-center gap-2 text-sm text-ink">
                            <input type="checkbox" wire:model="is_active" class="w-4 h-4 rounded border-line">
                            <span>Aktif (tampil di Billing)</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm text-ink">
                            <input type="checkbox" wire:model="is_featured" class="w-4 h-4 rounded border-line">
                            <span>Tandai sebagai paket unggulan</span>
                        </label>
                    </div>

                    <div class="pt-4 border-t border-line flex justify-end gap-3">
                        <button type="button" wire:click="closeModal" class="min-h-11 px-4 rounded-md border border-line text-sm font-medium text-ink">Batal</button>
                        <button type="submit" class="min-h-11 px-5 rounded-md bg-navy-core text-navy-ink text-sm font-semibold">Simpan Paket</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
