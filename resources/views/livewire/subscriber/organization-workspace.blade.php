<div class="space-y-6">
    {{-- Flip7 Teal Gradient Header Banner --}}
    <header class="rounded-3xl bg-gradient-to-r from-[#177873] via-[#1E8C86] to-[#2BA8A2] p-5 sm:p-7 text-white f7-shadow-teal relative overflow-hidden">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative z-10">
            <div class="space-y-2 min-w-0">
                <div class="ml-2.5">
                    <span class="f7-ribbon">Tim Editorial B2B</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-wide text-white leading-tight">
                    Workspace Jurnal &amp; Tim Editorial
                </h1>
                <p class="text-sm font-medium text-white/90 max-w-xl">
                    Kelola pool kredit bersama, rubrik evaluasi jurnal, anggota dewan editor, dan riwayat sesi audit tim dalam satu ruang kerja.
                </p>
            </div>

            <button
                type="button"
                wire:click="$toggle('showCreateForm')"
                class="f7-btn-gold min-h-11 px-5 text-xs whitespace-nowrap shrink-0"
            >
                {{ $showCreateForm ? 'Tutup Form' : '+ Buat Organisasi' }}
            </button>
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

    @if ($showCreateForm)
        <section class="f7-card f7-card-gold p-5 sm:p-6 space-y-4">
            <h2 class="text-lg font-extrabold text-[var(--f7-ink)]">Buat Workspace Tim Editorial Baru</h2>
            <form wire:submit="createOrganization" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                <div>
                    <label for="org-name" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Nama Jurnal / LPPM</label>
                    <input id="org-name" type="text" wire:model="orgName" placeholder="Contoh: Jurnal Teknologi Informasi" class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold">
                    @error('orgName') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="org-issn" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">ISSN (Opsional)</label>
                    <input id="org-issn" type="text" wire:model="journalIssn" placeholder="Contoh: 2549-1234" class="f7-input w-full min-h-11 px-3.5 text-sm font-mono">
                    @error('journalIssn') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="org-init-credits" class="block text-xs font-extrabold text-[var(--f7-ink)] mb-1">Transfer Kredit Awal (Saldo: {{ $user->review_credits }})</label>
                    <input id="org-init-credits" type="number" min="0" max="{{ $user->review_credits }}" wire:model="initialCredits" class="f7-input w-full min-h-11 px-3.5 text-sm font-mono font-bold">
                    @error('initialCredits') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-3 flex justify-end gap-2.5 pt-2">
                    <button type="button" wire:click="$set('showCreateForm', false)" class="f7-btn-teal min-h-11 px-4 text-xs">Batal</button>
                    <button type="submit" class="f7-btn-gold min-h-11 px-6 text-xs">Buat Workspace</button>
                </div>
            </form>
        </section>
    @endif

    @if ($organizations->isEmpty())
        <section class="f7-card f7-card-teal p-8 sm:p-10 text-center space-y-4">
            <h2 class="text-xl font-extrabold text-[var(--f7-ink)]">Belum bergabung dengan tim editorial</h2>
            <p class="text-sm font-medium text-[var(--f7-muted)] max-w-lg mx-auto leading-relaxed">
                Buat workspace organisasi untuk mengelola pool kredit bersama bagi pengelola jurnal OJS, berbagi rubrik evaluasi tim, dan memantau seluruh sesi audit anggota.
            </p>
            <button type="button" wire:click="$set('showCreateForm', true)" class="f7-btn-gold min-h-11 px-6 text-sm">
                Buat Organisasi Pertama
            </button>
        </section>
    @else
        @if ($organizations->count() > 1)
            <div class="flex flex-wrap gap-2" role="tablist" aria-label="Pilih organisasi">
                @foreach ($organizations as $org)
                    <button
                        type="button"
                        role="tab"
                        wire:click="selectOrganization({{ $org->id }})"
                        class="min-h-10 px-4 rounded-full text-xs font-extrabold whitespace-nowrap {{ $activeOrg?->id === $org->id ? 'f7-nav-active' : 'f7-bounce bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] text-[var(--f7-muted)] hover:border-[var(--f7-teal)]' }}"
                    >
                        {{ $org->name }} ({{ $org->shared_credits }})
                    </button>
                @endforeach
            </div>
        @endif

        @if ($activeOrg)
            {{-- Shared Credit Pool & Transfer --}}
            <section class="f7-card f7-card-gold p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl font-extrabold text-[var(--f7-ink)]">{{ $activeOrg->name }}</h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-[var(--f7-cream)] border border-[var(--f7-border)] text-[11px] font-extrabold text-[var(--f7-teal-ink)]">
                            {{ match ($myRole) { 'chief_editor' => 'Chief Editor', 'section_editor' => 'Section Editor', default => 'Reviewer' } }}
                        </span>
                    </div>
                    <p class="text-xs font-mono text-[var(--f7-muted)]">
                        ISSN: {{ $activeOrg->journal_issn ?: 'Belum diisi' }} | Anggota: {{ $activeOrg->memberships->count() }} orang
                    </p>
                    <p class="font-mono text-2xl font-extrabold text-[var(--f7-teal-ink)]">
                        {{ $activeOrg->shared_credits }} <span class="font-sans text-sm font-bold text-[var(--f7-muted)]">kredit bersama</span>
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-end gap-2.5 shrink-0">
                    <form wire:submit="transferCredits" class="flex items-end gap-2">
                        <div>
                            <label for="transfer-amount" class="block text-[11px] font-extrabold text-[var(--f7-muted)] mb-1">Pindahkan dari pribadi ({{ $user->review_credits }})</label>
                            <input id="transfer-amount" type="number" min="1" max="{{ max(1, $user->review_credits) }}" wire:model="transferAmount" class="f7-input w-28 min-h-11 px-3 text-sm font-mono font-bold text-center">
                        </div>
                        <button type="submit" @disabled($user->review_credits < 1) class="f7-btn-teal min-h-11 px-4 text-xs whitespace-nowrap">
                            Transfer Kredit
                        </button>
                    </form>
                    <a href="{{ route('reviews.create', ['org' => $activeOrg->id]) }}" class="f7-btn-gold min-h-11 px-4 text-xs whitespace-nowrap">
                        Audit dengan Pool Tim
                    </a>
                </div>
            </section>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                {{-- Members Card --}}
                <section class="lg:col-span-6 f7-card f7-card-teal p-5 space-y-4">
                    <div class="f7-section-title">
                        <h3 class="text-base font-extrabold">Anggota Tim Editorial</h3>
                    </div>

                    @if ($isEditor)
                        <form wire:submit="inviteMember" class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-3.5 space-y-2.5">
                            <p class="text-xs font-extrabold text-[var(--f7-ink)]">Undang Anggota (Akun Bestari.ai Terdaftar)</p>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input type="email" wire:model="inviteEmail" placeholder="email@kampus.ac.id" class="f7-input flex-1 min-h-10 px-3 text-sm font-mono">
                                <select wire:model="inviteRole" class="f7-input min-h-10 px-2.5 text-xs font-semibold">
                                    <option value="reviewer">Reviewer</option>
                                    <option value="section_editor">Section Editor</option>
                                    @if ($myRole === 'chief_editor')
                                        <option value="chief_editor">Chief Editor</option>
                                    @endif
                                </select>
                                <button type="submit" class="f7-btn-gold min-h-10 px-4 text-xs whitespace-nowrap">Undang</button>
                            </div>
                            @error('inviteEmail') <p class="text-xs font-bold text-[var(--f7-coral-ink)]">{{ $message }}</p> @enderror
                        </form>
                    @endif

                    <div class="overflow-x-auto rounded-2xl border-2 border-[var(--f7-border)]">
                        <table class="w-full text-left border-collapse text-sm min-w-[380px]">
                            <thead>
                                <tr class="bg-[var(--f7-cream)] border-b-2 border-[var(--f7-border)] text-[11px] font-extrabold uppercase text-[var(--f7-ink)]">
                                    <th class="py-2.5 px-3">Anggota</th>
                                    <th class="py-2.5 px-3">Peran</th>
                                    @if ($myRole === 'chief_editor')
                                        <th class="py-2.5 px-3 text-right">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--f7-border)]">
                                @foreach ($activeOrg->memberships as $membership)
                                    <tr>
                                        <td class="py-2.5 px-3">
                                            <div class="font-bold text-xs text-[var(--f7-ink)]">{{ $membership->user?->name ?? '-' }}</div>
                                            <div class="font-mono text-[11px] text-[var(--f7-muted)]">{{ $membership->user?->email ?? '-' }}</div>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-[var(--f7-cream)] border border-[var(--f7-border)] text-[10px] font-extrabold text-[var(--f7-teal-ink)] whitespace-nowrap">
                                                {{ $membership->roleLabel() }}
                                            </span>
                                        </td>
                                        @if ($myRole === 'chief_editor')
                                            <td class="py-2.5 px-3 text-right">
                                                @if ($membership->user_id !== $activeOrg->owner_id)
                                                    <button
                                                        type="button"
                                                        wire:click="removeMember({{ $membership->user_id }})"
                                                        wire:confirm="Hapus anggota ini dari tim editorial?"
                                                        class="text-xs font-bold text-[var(--f7-coral-ink)] hover:underline"
                                                    >
                                                        Hapus
                                                    </button>
                                                @else
                                                    <span class="text-[11px] font-mono text-[var(--f7-muted)]">Pemilik</span>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                {{-- Shared Rubrics Card --}}
                <section class="lg:col-span-6 f7-card f7-card-sky p-5 space-y-4">
                    <div class="f7-section-title">
                        <h3 class="text-base font-extrabold">Rubrik Bersama Jurnal</h3>
                    </div>

                    @if ($isEditor)
                        <form wire:submit="createSharedRubric" class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-3.5 space-y-2.5">
                            <p class="text-xs font-extrabold text-[var(--f7-ink)]">Tambah Rubrik Bersama (5 Kriteria Standar)</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <input type="text" wire:model="rubricName" placeholder="Nama rubrik jurnal" class="f7-input min-h-10 px-3 text-sm">
                                <select wire:model="rubricTier" class="f7-input min-h-10 px-2.5 text-xs font-semibold">
                                    <option value="sinta_1_2">SINTA 1-2</option>
                                    <option value="sinta_3_6">SINTA 3-6</option>
                                    <option value="scopus_q1_q2">Scopus Q1-Q2</option>
                                    <option value="scopus_q3_q4">Scopus Q3-Q4</option>
                                </select>
                            </div>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input type="text" wire:model="rubricDiscipline" placeholder="Disiplin ilmu (opsional)" class="f7-input flex-1 min-h-10 px-3 text-sm">
                                <button type="submit" class="f7-btn-teal min-h-10 px-4 text-xs whitespace-nowrap">Simpan Rubrik</button>
                            </div>
                            @error('rubricName') <p class="text-xs font-bold text-[var(--f7-coral-ink)]">{{ $message }}</p> @enderror
                        </form>
                    @endif

                    @if ($orgRubrics->isEmpty())
                        <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-dashed border-[var(--f7-dashed)] p-6 text-center text-xs font-semibold text-[var(--f7-muted)]">
                            Belum ada rubrik bersama pada organisasi ini.
                        </div>
                    @else
                        <div class="space-y-2.5">
                            @foreach ($orgRubrics as $rubric)
                                <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-3.5 flex items-center justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-extrabold text-[var(--f7-ink)]">{{ $rubric->name }}</p>
                                        <p class="text-[11px] font-mono text-[var(--f7-muted)]">
                                            {{ strtoupper(str_replace('_', ' ', $rubric->tier_category)) }} | {{ $rubric->discipline ?: 'Semua Disiplin' }}
                                        </p>
                                    </div>
                                    <span class="rounded-full bg-[var(--f7-card)] border border-[var(--f7-border)] px-2.5 py-0.5 font-mono text-[10px] font-bold text-[var(--f7-teal-ink)] whitespace-nowrap">
                                        {{ count($rubric->criteria_schema ?? []) }} kriteria
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            {{-- Team Review Sessions --}}
            <section class="f7-card f7-card-teal p-5 sm:p-6 space-y-4">
                <div class="f7-section-title flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-lg font-extrabold">Sesi Audit Anggota Tim</h3>
                    <a href="{{ route('reviews.batch') }}" class="f7-btn-teal min-h-9 px-3.5 text-xs whitespace-nowrap">
                        Buka Batch Desk-Eval
                    </a>
                </div>

                @if ($orgSessions->isEmpty())
                    <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-dashed border-[var(--f7-dashed)] p-8 text-center text-sm font-semibold text-[var(--f7-muted)]">
                        Belum ada sesi audit menggunakan pool kredit bersama tim ini.
                    </div>
                @else
                    <div class="overflow-x-auto rounded-2xl border-2 border-[var(--f7-border)]">
                        <table class="w-full text-left border-collapse min-w-[660px] text-sm">
                            <thead>
                                <tr class="bg-[var(--f7-cream)] border-b-2 border-[var(--f7-border)] text-[11px] font-extrabold uppercase text-[var(--f7-ink)]">
                                    <th class="py-3 px-3">Kode Naskah</th>
                                    <th class="py-3 px-3">Reviewer</th>
                                    <th class="py-3 px-3">Tier &amp; Disiplin</th>
                                    <th class="py-3 px-3">Status</th>
                                    <th class="py-3 px-3">Rekomendasi</th>
                                    <th class="py-3 px-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--f7-border)]">
                                @foreach ($orgSessions as $session)
                                    <tr>
                                        <td class="py-3 px-3 font-mono text-xs font-extrabold text-[var(--f7-ink)] whitespace-nowrap">{{ $session->manuscript_code }}</td>
                                        <td class="py-3 px-3 text-xs font-semibold text-[var(--f7-ink)]">{{ $session->user?->name ?? '-' }}</td>
                                        <td class="py-3 px-3 text-xs text-[var(--f7-muted)]">{{ $session->tierLabel() }} | {{ $session->discipline }}</td>
                                        <td class="py-3 px-3 text-xs font-bold text-[var(--f7-teal-ink)]">{{ ucfirst($session->status) }} ({{ $session->progress_percentage }}%)</td>
                                        <td class="py-3 px-3 text-xs font-bold text-[var(--f7-ink)]">{{ $session->final_recommendation ? $session->recommendationLabel() : '-' }}</td>
                                        <td class="py-3 px-3 text-right">
                                            <a href="{{ route('reviews.show', $session) }}" class="f7-btn-gold min-h-9 px-3 text-xs whitespace-nowrap">Workbench</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif
    @endif
</div>
