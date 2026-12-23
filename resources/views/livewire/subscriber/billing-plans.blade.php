<div
    class="space-y-6"
    x-data="window.bestariSnapCheckout(@js(config('services.midtrans.snap_js_url')), @js(config('services.midtrans.client_key')), $wire)"
    @open-midtrans-snap.window="openSnap($event.detail.snapToken, $event.detail.orderId)"
>
    {{-- Flip7 Teal Gradient Header Banner --}}
    <header class="rounded-3xl bg-gradient-to-r from-[#177873] via-[#1E8C86] to-[#2BA8A2] p-5 sm:p-7 text-white f7-shadow-teal relative overflow-hidden">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5 relative z-10">
            <div class="space-y-2.5 min-w-0">
                <div class="ml-2.5">
                    <span class="f7-ribbon">Billing &amp; Kuota</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-wide text-white leading-tight">
                    Billing &amp; Paket Kuota
                </h1>
                <p class="text-sm font-medium text-white/90 max-w-xl">
                    Pilih paket kuota telaah sesuai kebutuhan. Pembayaran diproses melalui Midtrans Snap (QRIS, Virtual Account, e-wallet).
                </p>
            </div>

            <div class="rounded-2xl bg-black/25 border-2 border-white/25 px-5 py-3.5 min-w-[200px] text-left md:text-right shrink-0">
                <p class="text-[11px] font-bold tracking-widest uppercase text-white/80">Saldo Saat Ini</p>
                <p class="mt-1 font-mono text-2xl sm:text-3xl font-extrabold text-[#FFD23F] tracking-tight" style="text-shadow: 0 2px 6px rgba(0,0,0,0.28);">
                    {{ $user->review_credits }} <span class="font-sans text-sm font-bold text-white/85">kredit</span>
                </p>
            </div>
        </div>
    </header>

    @if ($statusMessage)
        <div class="f7-card f7-card-teal p-4 text-sm font-semibold text-[var(--f7-ink)]" role="status">
            {{ $statusMessage }}
        </div>
    @endif

    @if ($errorMessage)
        <div class="f7-card f7-card-coral p-4 text-sm font-semibold text-[var(--f7-coral-ink)]" role="alert">
            {{ $errorMessage }}
        </div>
    @endif

    {{-- Cream Promo Code Bar --}}
    <section class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-4 f7-shadow-card">
        <form wire:submit="applyPromoCode" class="flex flex-col sm:flex-row sm:items-center gap-3 justify-between">
            <div class="space-y-0.5">
                <label for="billing-promo-input" class="block text-xs font-extrabold uppercase tracking-wider text-[var(--f7-teal-ink)]">
                    Kode Promo / Voucher Workshop
                </label>
                <p class="text-xs font-medium text-[var(--f7-muted)]">
                    Punya kode diskon atau bonus kredit? Terapkan sebelum memilih paket.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto shrink-0">
                <input
                    id="billing-promo-input"
                    type="text"
                    wire:model="promoCodeInput"
                    placeholder="Contoh: OJS2026"
                    class="f7-input min-h-11 flex-1 sm:flex-none sm:w-44 px-3.5 text-sm font-mono uppercase font-bold"
                >
                <button type="submit" wire:loading.attr="disabled" wire:target="applyPromoCode" class="f7-btn-gold min-h-11 px-4 text-xs whitespace-nowrap">
                    Terapkan Promo
                </button>
                @if ($appliedPromoCode !== '')
                    <button type="button" wire:click="clearPromoCode" class="f7-bounce min-h-11 px-3.5 rounded-full bg-[var(--f7-card)] border-2 border-[var(--f7-border)] text-xs font-bold text-[var(--f7-coral-ink)] hover:border-[var(--f7-coral)] whitespace-nowrap">
                        Hapus
                    </button>
                @endif
            </div>
        </form>
        @if ($promoSummary)
            <p class="mt-2.5 text-xs font-extrabold text-[var(--f7-success-ink)]">{{ $promoSummary }}</p>
        @endif
        @if ($promoError)
            <p class="mt-2.5 text-xs font-extrabold text-[var(--f7-coral-ink)]" role="alert">{{ $promoError }}</p>
        @endif
    </section>

    <section aria-label="Daftar paket berlangganan">
        @if ($plans->isEmpty())
            <div class="f7-card f7-card-teal p-8 text-center text-sm font-semibold text-[var(--f7-muted)]">
                Saat ini belum ada paket aktif yang tersedia. Silakan hubungi administrator.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-stretch">
                @foreach ($plans as $plan)
                    <article class="f7-card {{ $plan->is_featured ? 'f7-card-gold' : 'f7-card-teal' }} p-6 flex flex-col">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-xl font-extrabold text-[var(--f7-ink)]">{{ $plan->name }}</h2>
                                <p class="font-mono text-xs font-bold text-[var(--f7-muted)] mt-1">{{ $plan->durationLabel() }}</p>
                            </div>
                            @if ($plan->is_featured)
                                <span class="rounded-full bg-gradient-to-r from-[#FFD23F] to-[#E6B800] text-[#2C3E50] text-xs font-extrabold px-3 py-1 f7-shadow-gold shrink-0">
                                    Populer
                                </span>
                            @endif
                        </div>

                        <div class="mt-5 pb-5 border-b-2 border-dashed border-[var(--f7-dashed)]">
                            @php
                                $preview = $promoPreviews[$plan->id] ?? null;
                            @endphp
                            @if ($preview && $preview['discount_amount'] > 0)
                                <p class="font-mono text-xs font-bold text-[var(--f7-muted)] line-through">{{ $plan->formattedPrice() }}</p>
                                <p class="font-mono text-3xl font-extrabold text-[var(--f7-teal-ink)] tracking-tight">
                                    Rp{{ number_format($preview['final_amount'], 0, ',', '.') }}
                                </p>
                            @else
                                <p class="font-mono text-3xl font-extrabold text-[var(--f7-ink)] tracking-tight">{{ $plan->formattedPrice() }}</p>
                            @endif
                            <p class="text-sm font-extrabold text-[var(--f7-teal-ink)] mt-1">
                                {{ $plan->credits_included }} kuota telaah naskah
                                @if ($preview && $preview['bonus_credits'] > 0)
                                    <span class="inline-flex ml-1 px-2 py-0.5 rounded-full bg-[#FFE47A]/60 border border-[#E6B800] text-[10px] font-extrabold text-[#2C3E50] dark:bg-[#FFD23F]/20 dark:text-[#FFE47A]">
                                        +{{ $preview['bonus_credits'] }} bonus
                                    </span>
                                @endif
                            </p>
                            @if ($plan->description)
                                <p class="text-sm font-medium text-[var(--f7-muted)] mt-3 leading-relaxed">{{ $plan->description }}</p>
                            @endif
                        </div>

                        <ul class="mt-5 space-y-2.5 text-sm font-medium text-[var(--f7-ink)] flex-1">
                            @foreach (($plan->features_list ?? []) as $feature)
                                <li class="flex items-start gap-2.5">
                                    <span class="w-5 h-5 rounded-full bg-[var(--f7-primary-bg)] text-[var(--f7-teal-ink)] font-mono text-xs font-extrabold inline-flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">+</span>
                                    <span>{{ $feature }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <button
                            type="button"
                            wire:click="selectPlan({{ $plan->id }})"
                            wire:loading.attr="disabled"
                            wire:target="selectPlan({{ $plan->id }})"
                            class="mt-6 w-full min-h-12 px-5 text-sm {{ $plan->is_featured ? 'f7-btn-gold' : 'f7-btn-teal' }}"
                        >
                            <span wire:loading.remove wire:target="selectPlan({{ $plan->id }})">Pilih Paket</span>
                            <span wire:loading wire:target="selectPlan({{ $plan->id }})">Menyiapkan pembayaran...</span>
                        </button>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="f7-card f7-card-sky p-5 sm:p-6 space-y-4">
        <div class="f7-section-title">
            <h2 class="text-lg font-extrabold">Riwayat Pembayaran Saya</h2>
        </div>

        @if ($transactions->isEmpty())
            <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-dashed border-[var(--f7-dashed)] p-8 text-center text-sm font-semibold text-[var(--f7-muted)]">
                Belum ada riwayat transaksi pembayaran pada akun ini.
            </div>
        @else
            <div class="overflow-x-auto rounded-2xl border-2 border-[var(--f7-border)]">
                <table class="w-full text-left border-collapse min-w-[660px] text-sm">
                    <thead>
                        <tr class="bg-[var(--f7-cream)] border-b-2 border-[var(--f7-border)] text-xs font-extrabold uppercase tracking-wide text-[var(--f7-ink)]">
                            <th class="py-3 px-4">Order ID</th>
                            <th class="py-3 px-4">Paket</th>
                            <th class="py-3 px-4">Nominal</th>
                            <th class="py-3 px-4">Metode</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--f7-border)]">
                        @foreach ($transactions as $tx)
                            <tr class="hover:bg-[var(--f7-primary-bg)]/60 transition-colors">
                                <td class="py-3 px-4">
                                    <span class="font-mono text-xs font-extrabold text-[var(--f7-ink)]">{{ $tx->order_id }}</span>
                                    <div class="text-[11px] font-mono text-[var(--f7-muted)] mt-0.5">{{ $tx->created_at->format('d M Y, H:i') }}</div>
                                </td>
                                <td class="py-3 px-4 font-semibold text-[var(--f7-ink)]">
                                    <div>{{ $tx->subscriptionPlan?->name ?? '-' }}</div>
                                    @if ($tx->promoCode)
                                        <span class="inline-flex mt-0.5 px-2 py-0.5 rounded-full bg-[var(--f7-cream)] border border-[var(--f7-border)] font-mono text-[10px] font-bold text-[var(--f7-teal-ink)]">
                                            {{ $tx->promoCode->code }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 font-mono font-extrabold text-[var(--f7-ink)]">{{ $tx->formattedAmount() }}</td>
                                <td class="py-3 px-4 font-mono text-xs uppercase text-[var(--f7-muted)]">{{ $tx->payment_type ?? '-' }}</td>
                                <td class="py-3 px-4">
                                    @php
                                        $badgeClass = match ($tx->status) {
                                            'paid' => 'bg-[var(--f7-primary-bg)] text-[var(--f7-success-ink)] border-[var(--f7-success)]',
                                            'pending' => 'bg-[#FFE47A]/50 text-[#2C3E50] border-[#E6B800] dark:bg-[#FFD23F]/20 dark:text-[#FFE47A]',
                                            default => 'bg-[#FFE8E1] text-[var(--f7-coral-ink)] border-[var(--f7-coral)] dark:bg-[#EF6C4A]/20',
                                        };
                                    @endphp
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full border-2 text-[11px] font-extrabold uppercase whitespace-nowrap {{ $badgeClass }}">
                                        {{ $tx->status }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    @if ($tx->status === 'pending' && $tx->snap_token)
                                        <button
                                            type="button"
                                            wire:click="resumeTransaction('{{ $tx->id }}')"
                                            class="f7-btn-teal min-h-9 px-3.5 text-xs whitespace-nowrap"
                                        >
                                            Lanjutkan Bayar
                                        </button>
                                    @elseif ($tx->paid_at)
                                        <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                            <span class="text-xs font-bold text-[var(--f7-success-ink)] whitespace-nowrap">Lunas {{ $tx->paid_at->format('d/m/Y') }}</span>
                                            <a
                                                href="{{ route('billing.invoice', $tx) }}"
                                                class="f7-btn-teal min-h-9 px-3 text-xs whitespace-nowrap"
                                            >
                                                Kwitansi PDF
                                            </a>
                                        </div>
                                    @else
                                        <span class="text-xs text-[var(--f7-muted)]">-</span>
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
