<div class="space-y-6">
    <div>
        <h1 class="font-serif text-3xl font-semibold text-ink">Pengguna &amp; Penyesuaian Kredit</h1>
        <p class="mt-1 text-sm text-ink-muted">Kelola hak akses role, status aktif akun, dan kompensasi kredit manual dengan catatan audit.</p>
    </div>

    @if ($feedbackMessage)
        <div class="p-4 rounded-md border border-emerald-core/40 bg-surface-muted text-sm text-ink" role="status">
            {{ $feedbackMessage }}
        </div>
    @endif

    @if ($errorMessage)
        <div class="p-4 rounded-md border border-red-700/40 bg-red-50 dark:bg-red-950/40 text-sm text-red-900 dark:text-red-200" role="alert">
            {{ $errorMessage }}
        </div>
    @endif

    <section class="bg-surface border border-line rounded-lg overflow-hidden">
        <div class="p-4 border-b border-line flex flex-col sm:flex-row gap-3 justify-between">
            <div class="flex-1 max-w-md">
                <label for="admin-user-search" class="sr-only">Cari nama atau email pengguna</label>
                <input
                    id="admin-user-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama atau email..."
                    class="w-full min-h-11 px-3.5 rounded-md border border-line bg-paper text-sm text-ink"
                >
            </div>
            <div class="flex items-center gap-2">
                <label for="admin-role-filter" class="text-xs font-medium text-ink-muted">Role</label>
                <select id="admin-role-filter" wire:model.live="roleFilter" class="min-h-11 px-3 rounded-md border border-line bg-paper text-sm text-ink">
                    <option value="all">Semua</option>
                    <option value="subscriber">Subscriber</option>
                    <option value="super_admin">Super Admin</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[780px] text-sm">
                <thead>
                    <tr class="border-b border-line bg-surface-muted text-xs font-semibold text-ink-muted">
                        <th class="py-3 px-4">Pengguna</th>
                        <th class="py-3 px-4">Role</th>
                        <th class="py-3 px-4">Saldo Kredit</th>
                        <th class="py-3 px-4">Paket</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($users as $user)
                        <tr>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-ink">{{ $user->name }}</div>
                                <div class="text-xs text-ink-muted font-mono">{{ $user->email }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-xs {{ $user->role === 'super_admin' ? 'text-navy-core font-semibold' : 'text-ink-muted' }}">
                                {{ $user->role }}
                            </td>
                            <td class="py-3.5 px-4 font-mono font-semibold text-emerald-core">
                                {{ $user->review_credits }}
                            </td>
                            <td class="py-3.5 px-4 text-xs text-ink-muted">
                                {{ $user->subscriptionPlan?->name ?? 'Default' }}
                            </td>
                            <td class="py-3.5 px-4 text-xs font-semibold {{ $user->is_active ? 'text-emerald-core' : 'text-red-700 dark:text-red-300' }}">
                                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex flex-wrap justify-end gap-2">
                                    @if ($user->role === 'subscriber')
                                        <a href="{{ route('admin.offers', ['user' => $user->id]) }}" class="inline-flex items-center min-h-9 px-3 rounded border border-navy-core text-xs font-semibold text-navy-core hover:bg-surface-muted whitespace-nowrap">
                                            Kirim Penawaran
                                        </a>
                                    @endif
                                    <button type="button" wire:click="openAdjustModal({{ $user->id }})" class="min-h-9 px-3 rounded border border-emerald-core text-xs font-semibold text-emerald-core hover:bg-surface-muted">
                                        Adjust Kredit
                                    </button>
                                    @if ($user->id !== auth()->id())
                                        <button type="button" wire:click="toggleRole({{ $user->id }})" class="min-h-9 px-3 rounded border border-line text-xs font-medium text-ink hover:bg-surface-muted">
                                            Ubah Role
                                        </button>
                                        <button type="button" wire:click="toggleActive({{ $user->id }})" class="min-h-9 px-3 rounded border border-line text-xs font-medium text-ink hover:bg-surface-muted">
                                            {{ $user->is_active ? 'Suspend' : 'Aktifkan' }}
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-sm text-ink-muted">Tidak ada pengguna yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="p-4 border-t border-line">
                {{ $users->links() }}
            </div>
        @endif
    </section>

    @if ($adjustingUser)
        <div
            class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-labelledby="adjust-modal-title"
            @keydown.escape.window="$wire.closeAdjustModal()"
        >
            <div class="bg-surface border border-line rounded-lg max-w-lg w-full p-6 space-y-5">
                <div>
                    <h2 id="adjust-modal-title" class="font-serif text-xl font-semibold text-ink">Adjust Kredit Manual</h2>
                    <p class="text-sm text-ink-muted mt-1">{{ $adjustingUser->name }} ({{ $adjustingUser->email }}) | Saldo saat ini: <strong class="font-mono text-ink">{{ $adjustingUser->review_credits }}</strong></p>
                </div>

                <form wire:submit="applyCreditAdjustment" class="space-y-4">
                    <div>
                        <label for="adjust-delta" class="block text-sm font-medium text-ink mb-1">Perubahan Kredit (gunakan minus untuk mengurangi)</label>
                        <input id="adjust-delta" type="number" wire:model="adjustDelta" class="w-full min-h-11 px-3 rounded-md border border-line bg-paper font-mono text-sm text-ink">
                        @error('adjustDelta') <p class="text-xs text-red-700 dark:text-red-300 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="adjust-reason" class="block text-sm font-medium text-ink mb-1">Alasan Penyesuaian (Tercatat di Log Audit)</label>
                        <textarea id="adjust-reason" rows="3" wire:model="adjustReason" placeholder="Contoh: Kompensasi kendala koneksi atau promo workshop OJS" class="w-full p-2.5 rounded-md border border-line bg-paper text-sm text-ink"></textarea>
                        @error('adjustReason') <p class="text-xs text-red-700 dark:text-red-300 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" wire:click="closeAdjustModal" class="min-h-11 px-4 rounded-md border border-line text-sm font-medium text-ink">Batal</button>
                        <button type="submit" class="min-h-11 px-5 rounded-md bg-navy-core text-navy-ink text-sm font-semibold">Simpan Penyesuaian</button>
                    </div>
                </form>

                @if ($recentAdjustments->isNotEmpty())
                    <div class="pt-4 border-t border-line space-y-2">
                        <h3 class="text-xs font-semibold text-ink-muted uppercase">Riwayat Penyesuaian Terakhir</h3>
                        <ul class="space-y-2 text-xs">
                            @foreach ($recentAdjustments as $adj)
                                <li class="p-2.5 rounded bg-paper border border-line">
                                    <div class="flex justify-between gap-2 font-mono">
                                        <span class="{{ $adj->delta >= 0 ? 'text-emerald-core font-semibold' : 'text-red-700 dark:text-red-300 font-semibold' }}">
                                            {{ $adj->delta >= 0 ? '+'.$adj->delta : $adj->delta }} (saldo: {{ $adj->balance_after }})
                                        </span>
                                        <span class="text-ink-muted">{{ $adj->created_at->format('d/m/Y H:i') }}</span>
                                    </div>
                                    <p class="text-ink mt-1">{{ $adj->reason }}</p>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
