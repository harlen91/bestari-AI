<div class="space-y-6">
    <div>
        <h1 class="font-serif text-3xl font-semibold text-ink">Log Transaksi Midtrans</h1>
        <p class="mt-1 text-sm text-ink-muted">Pantau status pembayaran dan inspeksi payload JSON webhook terakhir untuk audit finansial.</p>
    </div>

    <section class="bg-surface border border-line rounded-lg overflow-hidden">
        <div class="p-4 border-b border-line flex flex-col sm:flex-row gap-3 justify-between">
            <div class="flex-1 max-w-md">
                <label for="tx-search" class="sr-only">Cari order ID atau email</label>
                <input
                    id="tx-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari order ID (BST-...) atau email..."
                    class="w-full min-h-11 px-3.5 rounded-md border border-line bg-paper text-sm text-ink font-mono"
                >
            </div>
            <div class="flex items-center gap-2">
                <label for="tx-status" class="text-xs font-medium text-ink-muted">Status</label>
                <select id="tx-status" wire:model.live="statusFilter" class="min-h-11 px-3 rounded-md border border-line bg-paper text-sm text-ink">
                    <option value="all">Semua</option>
                    <option value="paid">Paid</option>
                    <option value="pending">Pending</option>
                    <option value="expired">Expired</option>
                    <option value="failed">Failed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[780px] text-sm">
                <thead>
                    <tr class="border-b border-line bg-surface-muted text-xs font-semibold text-ink-muted">
                        <th class="py-3 px-4">Order ID</th>
                        <th class="py-3 px-4">Pengguna</th>
                        <th class="py-3 px-4">Paket</th>
                        <th class="py-3 px-4">Nominal</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Audit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($transactions as $tx)
                        <tr>
                            <td class="py-3 px-4">
                                <div class="font-mono text-xs font-medium text-ink">{{ $tx->order_id }}</div>
                                <div class="text-xs text-ink-muted">{{ $tx->created_at->format('d M Y, H:i') }}</div>
                            </td>
                            <td class="py-3 px-4 text-xs font-mono text-ink">{{ $tx->user?->email ?? '-' }}</td>
                            <td class="py-3 px-4 text-ink">
                                <div>{{ $tx->subscriptionPlan?->name ?? '-' }}</div>
                                @if ($tx->promoCode)
                                    <span class="inline-flex mt-0.5 px-1.5 py-0.5 rounded bg-surface-muted border border-line font-mono text-[10px] font-semibold text-ink-muted">
                                        {{ $tx->promoCode->code }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono text-ink">{{ $tx->formattedAmount() }}</td>
                            <td class="py-3 px-4 uppercase text-xs font-semibold {{ $tx->status === 'paid' ? 'text-emerald-core' : ($tx->status === 'pending' ? 'text-ochre' : 'text-red-700 dark:text-red-300') }}">
                                {{ $tx->status }}
                                @if ($tx->payment_type)
                                    <div class="font-normal text-ink-muted lowercase">{{ $tx->payment_type }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @if ($tx->status === 'paid')
                                        <a href="{{ route('billing.invoice', $tx) }}" class="inline-flex items-center min-h-9 px-3 rounded border border-line text-xs font-semibold text-emerald-core hover:bg-surface-muted whitespace-nowrap">
                                            Kwitansi PDF
                                        </a>
                                    @endif
                                    <button type="button" wire:click="inspectPayload('{{ $tx->id }}')" class="min-h-9 px-3 rounded border border-line text-xs font-semibold text-navy-core hover:bg-surface-muted whitespace-nowrap">
                                        Detail JSON
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-sm text-ink-muted">Tidak ada transaksi ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transactions->hasPages())
            <div class="p-4 border-t border-line">
                {{ $transactions->links() }}
            </div>
        @endif
    </section>

    @if ($selectedTransaction)
        <div
            class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-labelledby="tx-modal-title"
            @keydown.escape.window="$wire.closeModal()"
        >
            <div class="bg-surface border border-line rounded-lg max-w-2xl w-full p-6 space-y-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="tx-modal-title" class="font-serif text-xl font-semibold text-ink">Payload Webhook Midtrans</h2>
                        <p class="font-mono text-xs text-ink-muted mt-1">{{ $selectedTransaction->order_id }} | {{ $selectedTransaction->status }}</p>
                    </div>
                    <button type="button" wire:click="closeModal" class="min-h-10 px-3 rounded border border-line text-xs font-medium text-ink">Tutup</button>
                </div>

                <pre class="p-4 rounded-md border border-line bg-paper font-mono text-xs text-ink overflow-x-auto max-h-[60vh]">{{ json_encode($selectedTransaction->midtrans_payload ?? ['message' => 'Belum ada payload webhook yang diterima untuk transaksi ini.'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
            </div>
        </div>
    @endif
</div>
