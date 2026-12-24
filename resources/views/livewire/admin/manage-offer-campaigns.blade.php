<div
    class="space-y-6"
    @if ($activeCampaign && $activeCampaign->isSending())
        wire:init="processBatch"
        x-on:bestari-next-offer-batch.window="setTimeout(() => $wire.processBatch(), 350)"
    @endif
>
    {{-- Flip7 Teal Gradient Header Banner --}}
    <header class="rounded-3xl bg-gradient-to-r from-[#177873] via-[#1E8C86] to-[#2BA8A2] p-5 sm:p-7 text-white f7-shadow-teal relative overflow-hidden">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative z-10">
            <div class="space-y-2 min-w-0">
                <div class="ml-2.5">
                    <span class="f7-ribbon">Kampanye Email</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-wide text-white leading-tight">
                    Penawaran Paket Berlangganan
                </h1>
                <p class="text-sm font-medium text-white/90 max-w-xl">
                    Kirim penawaran paket dan kode promo ke segmen pengguna terverifikasi secara bertahap (5 email per request, aman untuk shared hosting dan dilengkapi tautan berhenti berlangganan).
                </p>
            </div>
            <div class="rounded-2xl bg-black/25 border-2 border-white/25 px-5 py-3.5 text-left md:text-right shrink-0">
                <p class="text-[11px] font-bold tracking-widest uppercase text-white/80">Estimasi Penerima</p>
                <p class="mt-0.5 font-mono text-2xl sm:text-3xl font-extrabold text-[#FFD23F]">
                    {{ $recipientCount }} <span class="font-sans text-xs font-bold text-white/85">akun</span>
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

    @if ($activeCampaign && $activeCampaign->isSending())
        <section class="f7-card f7-card-gold p-5 space-y-3" role="status">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="font-mono text-xs font-extrabold uppercase tracking-wider text-[var(--f7-teal-ink)]">Pengiriman Bertahap Aktif</p>
                    <h2 class="text-base font-extrabold text-[var(--f7-ink)]">{{ $activeCampaign->subject }}</h2>
                </div>
                <span class="font-mono text-xs font-extrabold text-[var(--f7-ink)]">
                    {{ $activeCampaign->sent_count }} terkirim / {{ $activeCampaign->failed_count }} gagal / {{ $activeCampaign->total_recipients }} total
                </span>
            </div>
            <div class="f7-progress-track">
                <div class="f7-progress-fill" style="width: {{ $activeCampaign->progressPercentage() }}%"></div>
            </div>
        </section>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        {{-- Composer Form --}}
        <section class="xl:col-span-7 f7-card f7-card-teal p-5 sm:p-6 space-y-5">
            <div class="f7-section-title flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-lg font-extrabold">Susun Email Penawaran</h2>
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" wire:click="applyPreset('trial_upgrade')" class="f7-bounce min-h-8 px-3 rounded-full bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] text-[11px] font-bold text-[var(--f7-ink)] hover:border-[var(--f7-teal)]">
                        Preset Uji Coba
                    </button>
                    <button type="button" wire:click="applyPreset('low_credit_topup')" class="f7-bounce min-h-8 px-3 rounded-full bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] text-[11px] font-bold text-[var(--f7-ink)] hover:border-[var(--f7-teal)]">
                        Preset Kredit Tipis
                    </button>
                    <button type="button" wire:click="applyPreset('ojs_promo')" class="f7-bounce min-h-8 px-3 rounded-full bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] text-[11px] font-bold text-[var(--f7-ink)] hover:border-[var(--f7-teal)]">
                        Preset Promo OJS
                    </button>
                </div>
            </div>

            <div class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="offer-segment" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Segmen Penerima</label>
                        <select id="offer-segment" wire:model.live="audience_segment" class="f7-input w-full min-h-11 px-3 text-sm font-semibold">
                            <option value="all_verified">Semua Pengguna Terverifikasi</option>
                            <option value="free_trial">Pengguna Uji Coba (Belum Berlangganan)</option>
                            <option value="low_credits">Saldo Kredit Menipis (&lt;= 1 kredit)</option>
                            <option value="expiring_soon">Langganan Akan/Sudah Berakhir (7 hari)</option>
                            <option value="specific_user">Pengguna Spesifik</option>
                        </select>
                    </div>

                    @if ($audience_segment === 'specific_user')
                        <div>
                            <label for="offer-target-user" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Pilih Pengguna</label>
                            <select id="offer-target-user" wire:model.live="target_user_id" class="f7-input w-full min-h-11 px-3 text-sm font-semibold">
                                <option value="">-- Pilih subscriber --</option>
                                @foreach ($subscribers as $sub)
                                    <option value="{{ $sub->id }}">
                                        {{ $sub->name }} ({{ $sub->email }}){{ ! $sub->allow_marketing_emails ? ' [Opt-Out]' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('target_user_id') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                        </div>
                    @else
                        <div>
                            <label for="offer-plan" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Paket yang Ditawarkan</label>
                            <select id="offer-plan" wire:model.live="subscription_plan_id" class="f7-input w-full min-h-11 px-3 text-sm font-semibold">
                                <option value="">Semua Paket Aktif</option>
                                @foreach ($plans as $plan)
                                    <option value="{{ $plan->id }}">{{ $plan->name }} ({{ $plan->formattedPrice() }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @if ($audience_segment === 'specific_user')
                        <div>
                            <label for="offer-plan-spec" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Paket yang Ditawarkan</label>
                            <select id="offer-plan-spec" wire:model.live="subscription_plan_id" class="f7-input w-full min-h-11 px-3 text-sm font-semibold">
                                <option value="">Semua Paket Aktif</option>
                                @foreach ($plans as $plan)
                                    <option value="{{ $plan->id }}">{{ $plan->name }} ({{ $plan->formattedPrice() }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="{{ $audience_segment === 'specific_user' ? '' : 'sm:col-span-2' }}">
                        <label for="offer-promo" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Kode Promo Opsional</label>
                        <select id="offer-promo" wire:model.live="promo_code_id" class="f7-input w-full min-h-11 px-3 text-sm font-semibold">
                            <option value="">Tanpa kode promo</option>
                            @foreach ($promos as $promo)
                                <option value="{{ $promo->id }}">{{ $promo->code }} ({{ $promo->typeLabel() }}: {{ $promo->formattedValue() }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="offer-subject" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Subjek Email</label>
                    <input id="offer-subject" type="text" wire:model.live.debounce.250ms="subject" class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold">
                    @error('subject') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="offer-headline" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Judul Banner Email</label>
                    <input id="offer-headline" type="text" wire:model.live.debounce.250ms="headline" class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold">
                    @error('headline') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="offer-intro" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Pesan Pembuka</label>
                    <textarea id="offer-intro" wire:model.live.debounce.250ms="intro_message" rows="4" class="f7-input w-full p-3 text-sm leading-relaxed"></textarea>
                    @error('intro_message') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="pt-3 border-t-2 border-dashed border-[var(--f7-dashed)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <button
                        type="button"
                        wire:click="sendTestEmail"
                        wire:loading.attr="disabled"
                        wire:target="sendTestEmail"
                        class="f7-btn-teal min-h-11 px-5 text-xs whitespace-nowrap"
                    >
                        <span wire:loading.remove wire:target="sendTestEmail">Kirim Uji Coba ke Email Saya</span>
                        <span wire:loading wire:target="sendTestEmail">Mengirim uji coba...</span>
                    </button>

                    <button
                        type="button"
                        wire:click="launchCampaign"
                        wire:confirm="Kirim email penawaran ini ke {{ $recipientCount }} penerima yang memenuhi syarat?"
                        wire:loading.attr="disabled"
                        wire:target="launchCampaign"
                        @disabled($recipientCount < 1 || ($activeCampaign && $activeCampaign->isSending()))
                        class="f7-btn-gold min-h-11 px-6 text-xs whitespace-nowrap"
                    >
                        <span wire:loading.remove wire:target="launchCampaign">Mulai Kirim ke {{ $recipientCount }} Penerima</span>
                        <span wire:loading wire:target="launchCampaign">Menyiapkan kampanye...</span>
                    </button>
                </div>
            </div>
        </section>

        {{-- Live Email Preview --}}
        <section class="xl:col-span-5 f7-card f7-card-sky p-5 space-y-4">
            <div class="f7-section-title">
                <h2 class="text-base font-extrabold">Pratinjau Email</h2>
            </div>

            <div class="rounded-2xl border-2 border-[var(--f7-border)] overflow-hidden bg-white text-[#1A1F24]">
                <div class="bg-gradient-to-br from-[#177873] via-[#1E8C86] to-[#2BA8A2] p-5 text-white space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-block bg-white border-2 border-[#FFD23F] rounded-lg px-2.5 py-0.5 text-xs font-extrabold tracking-wider text-[#177873]">
                            BESTARI<span class="text-[#E6B800]">.AI</span>
                        </span>
                        <span class="inline-block rounded-full bg-[#FFE47A] text-[#2C3E50] px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider">
                            Penawaran Paket
                        </span>
                    </div>
                    <h3 class="text-lg font-extrabold leading-snug text-white">{{ $headline ?: 'Judul Banner' }}</h3>
                </div>

                <div class="p-4 space-y-3 text-xs leading-relaxed">
                    <p class="font-bold text-[#1A1F24]">Halo [Nama Reviewer],</p>
                    <p class="text-[#374151] whitespace-pre-line">{{ $intro_message }}</p>

                    @if (! empty($previewPayload['promo']))
                        <div class="rounded-xl bg-[#FFFBEB] border-2 border-dashed border-[#E6B800] p-3 text-center">
                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#92400E]">Kode Promo Spesial</p>
                            <p class="font-mono text-base font-extrabold text-[#177873]">{{ $previewPayload['promo']['code'] }}</p>
                            <p class="text-[11px] font-bold text-[#374151]">
                                {{ $previewPayload['promo']['type_label'] }}: {{ $previewPayload['promo']['value_label'] }}
                            </p>
                        </div>
                    @endif

                    <div class="space-y-2">
                        @foreach (($previewPayload['plans'] ?? []) as $p)
                            <div class="rounded-xl bg-[#FAF8F3] border {{ ! empty($p['is_featured']) ? 'border-[#E6B800]' : 'border-[#D7D2C5]' }} p-3 flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-extrabold text-[#1A1F24]">{{ $p['name'] }}</p>
                                    <p class="text-[11px] font-bold text-[#177873]">{{ $p['credits_label'] }} | {{ $p['duration_label'] }}</p>
                                </div>
                                <div class="text-right shrink-0">
                                    @if (! empty($p['has_discount']))
                                        <p class="text-[10px] text-[#6B7280] line-through font-mono">{{ $p['original_price'] }}</p>
                                        <p class="font-mono font-extrabold text-[#177873]">{{ $p['final_price'] }}</p>
                                    @else
                                        <p class="font-mono font-extrabold text-[#1A1F24]">{{ $p['original_price'] }}</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-1 text-center">
                        <span class="inline-block rounded-full bg-[#FFD23F] border-2 border-[#E6B800] px-5 py-2 text-xs font-extrabold text-[#2C3E50]">
                            Pilih Paket Sekarang
                        </span>
                    </div>
                </div>
            </div>
        </section>
    </div>

    {{-- Campaign History --}}
    <section class="f7-card f7-card-teal p-5 sm:p-6 space-y-4">
        <div class="f7-section-title">
            <h2 class="text-lg font-extrabold">Riwayat Kampanye Penawaran</h2>
        </div>

        @if ($campaigns->isEmpty())
            <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-dashed border-[var(--f7-dashed)] p-8 text-center text-sm font-semibold text-[var(--f7-muted)]">
                Belum ada kampanye penawaran email yang dikirim.
            </div>
        @else
            <div class="overflow-x-auto rounded-2xl border-2 border-[var(--f7-border)]">
                <table class="w-full text-left border-collapse min-w-[720px] text-sm">
                    <thead>
                        <tr class="bg-[var(--f7-cream)] border-b-2 border-[var(--f7-border)] text-[11px] font-extrabold uppercase text-[var(--f7-ink)]">
                            <th class="py-3 px-3">Subjek &amp; Tanggal</th>
                            <th class="py-3 px-3">Segmen</th>
                            <th class="py-3 px-3">Paket / Promo</th>
                            <th class="py-3 px-3 text-center">Terkirim</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--f7-border)]">
                        @foreach ($campaigns as $campaign)
                            <tr>
                                <td class="py-3 px-3">
                                    <div class="font-bold text-xs text-[var(--f7-ink)]">{{ $campaign->subject }}</div>
                                    <div class="font-mono text-[11px] text-[var(--f7-muted)]">{{ $campaign->created_at->format('d M Y, H:i') }}</div>
                                </td>
                                <td class="py-3 px-3 text-xs text-[var(--f7-muted)]">
                                    {{ $campaign->segmentLabel() }}
                                    @if ($campaign->targetUser)
                                        <div class="font-mono text-[11px] text-[var(--f7-ink)]">{{ $campaign->targetUser->email }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-xs">
                                    <div class="font-semibold text-[var(--f7-ink)]">{{ $campaign->subscriptionPlan?->name ?? 'Semua Paket Aktif' }}</div>
                                    @if ($campaign->promoCode)
                                        <span class="inline-flex mt-0.5 px-2 py-0.5 rounded-full bg-[var(--f7-cream)] border border-[var(--f7-border)] font-mono text-[10px] font-bold text-[var(--f7-teal-ink)]">
                                            {{ $campaign->promoCode->code }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center font-mono text-xs text-[var(--f7-ink)]">
                                    <strong>{{ $campaign->sent_count }}</strong> / {{ $campaign->total_recipients }}
                                    @if ($campaign->failed_count > 0)
                                        <div class="text-[10px] font-bold text-[var(--f7-coral-ink)]">{{ $campaign->failed_count }} gagal</div>
                                    @endif
                                </td>
                                <td class="py-3 px-3">
                                    @php
                                        $badge = match ($campaign->status) {
                                            'completed' => 'bg-[var(--f7-primary-bg)] text-[var(--f7-success-ink)] border-[var(--f7-success)]',
                                            'sending' => 'bg-[#FFE47A]/50 text-[#2C3E50] border-[#E6B800] dark:bg-[#FFD23F]/20 dark:text-[#FFE47A]',
                                            default => 'bg-[#FFE8E1] text-[var(--f7-coral-ink)] border-[var(--f7-coral)] dark:bg-[#EF6C4A]/20',
                                        };
                                    @endphp
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full border-2 text-[10px] font-extrabold whitespace-nowrap {{ $badge }}">
                                        {{ $campaign->statusLabel() }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        @if ($campaign->status === 'sending')
                                            <button type="button" wire:click="resumeCampaign({{ $campaign->id }})" class="f7-btn-gold min-h-8 px-3 text-[11px]">Lanjutkan</button>
                                        @endif
                                        @if ($campaign->failed_count > 0)
                                            <button type="button" wire:click="retryFailed({{ $campaign->id }})" class="f7-btn-coral min-h-8 px-3 text-[11px]">Ulangi Gagal</button>
                                        @endif
                                        <button type="button" wire:click="inspectCampaign({{ $campaign->id }})" class="f7-btn-teal min-h-8 px-3 text-[11px]">Detail</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($campaigns->hasPages())
                <div class="pt-2">{{ $campaigns->links() }}</div>
            @endif
        @endif
    </section>

    @if ($inspectingCampaign)
        <div
            class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-labelledby="campaign-detail-title"
            @keydown.escape.window="$wire.closeDetailModal()"
        >
            <div class="f7-card f7-card-teal max-w-2xl w-full p-6 space-y-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="campaign-detail-title" class="text-xl font-extrabold text-[var(--f7-ink)]">Detail Pengiriman Kampanye</h2>
                        <p class="text-xs font-mono text-[var(--f7-muted)] mt-0.5">{{ $inspectingCampaign->subject }}</p>
                    </div>
                    <button type="button" wire:click="closeDetailModal" class="f7-btn-teal min-h-9 px-3 text-xs">Tutup</button>
                </div>

                <div class="overflow-x-auto max-h-[55vh] rounded-2xl border-2 border-[var(--f7-border)]">
                    <table class="w-full text-left border-collapse text-xs min-w-[480px]">
                        <thead>
                            <tr class="bg-[var(--f7-cream)] border-b-2 border-[var(--f7-border)] font-extrabold uppercase text-[var(--f7-ink)]">
                                <th class="py-2.5 px-3">Email</th>
                                <th class="py-2.5 px-3">Status</th>
                                <th class="py-2.5 px-3">Waktu / Error</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--f7-border)]">
                            @foreach ($inspectingCampaign->deliveries as $d)
                                <tr>
                                    <td class="py-2 px-3 font-mono text-[var(--f7-ink)]">{{ $d->email }}</td>
                                    <td class="py-2 px-3 font-extrabold uppercase {{ $d->status === 'sent' ? 'text-[var(--f7-success-ink)]' : ($d->status === 'failed' ? 'text-[var(--f7-coral-ink)]' : 'text-[var(--f7-muted)]') }}">{{ $d->status }}</td>
                                    <td class="py-2 px-3 text-[var(--f7-muted)]">{{ $d->error_message ?: ($d->sent_at?->format('d/m/Y H:i') ?? '-') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
