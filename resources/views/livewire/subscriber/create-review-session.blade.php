<div class="max-w-3xl mx-auto space-y-6">
    {{-- Flip7 Teal Gradient Header Banner --}}
    <header class="rounded-3xl bg-gradient-to-r from-[#177873] via-[#1E8C86] to-[#2BA8A2] p-5 sm:p-7 text-white f7-shadow-teal">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-2">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs font-bold text-[#FFE47A] hover:underline">
                    Kembali ke Riwayat Telaah
                </a>
                <div>
                    <span class="f7-ribbon">{{ $parent_session_id ? 'Audit Revisi Putaran '.$nextRoundNumber : 'Audit Baru' }}</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-wide text-white leading-tight">
                    {{ $parent_session_id ? 'Unggah Naskah Revisi (R'.$nextRoundNumber.')' : 'Unggah Naskah untuk Audit Forensik' }}
                </h1>
                <p class="text-sm font-medium text-white/90">
                    Satu sesi menggunakan 1 kredit secara atomik. Kredit dikembalikan otomatis bila proses gagal permanen.
                </p>
            </div>

            <div class="rounded-2xl bg-black/25 border-2 border-white/25 px-4 py-3 text-left sm:text-right shrink-0">
                <p class="text-[11px] font-bold tracking-widest uppercase text-white/80">{{ $selectedOrg ? 'Pool Kredit Tim' : 'Sisa Kredit' }}</p>
                <p class="mt-0.5 font-mono text-2xl font-extrabold {{ $availableCredits < 1 ? 'text-[#FF8A6A]' : 'text-[#FFD23F]' }}">
                    {{ $availableCredits }} <span class="font-sans text-xs font-bold text-white/80">naskah</span>
                </p>
            </div>
        </div>
    </header>

    @if ($parent_session_id)
        <div class="f7-card f7-card-gold p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm">
            <div class="space-y-0.5">
                <p class="font-extrabold text-[var(--f7-ink)]">
                    Mode Verifikasi Revisi Putaran {{ $nextRoundNumber }}
                </p>
                <p class="text-xs font-medium text-[var(--f7-muted)]">
                    Membandingkan naskah revisi terhadap <strong class="font-mono text-[var(--f7-ink)]">{{ $parentFindingCount }} temuan terpilih</strong> dari sesi
                    <a href="{{ route('reviews.show', $parent_session_id) }}" class="font-mono font-bold text-[var(--f7-teal-ink)] hover:underline">{{ $parentManuscriptCode }}</a>.
                </p>
            </div>
            <a href="{{ route('reviews.create') }}" class="f7-btn-teal min-h-9 px-3.5 text-xs shrink-0 whitespace-nowrap">
                Batalkan Mode Revisi
            </a>
        </div>
    @endif

    @if ($organizations->isNotEmpty())
        <section class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-4 f7-shadow-card flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <label for="organization_id" class="block text-xs font-extrabold uppercase tracking-wider text-[var(--f7-teal-ink)]">
                    Workspace &amp; Sumber Kredit
                </label>
                <p class="text-xs font-medium text-[var(--f7-muted)]">Pilih akun pribadi atau pool kredit bersama tim editorial.</p>
            </div>
            <select id="organization_id" wire:model.live="organization_id" class="f7-input min-h-11 px-3.5 text-sm font-semibold sm:w-80">
                <option value="">Pribadi ({{ $user->review_credits }} kredit)</option>
                @foreach ($organizations as $org)
                    <option value="{{ $org->id }}">Tim: {{ $org->name }} ({{ $org->shared_credits }} kredit bersama)</option>
                @endforeach
            </select>
        </section>
    @endif

    @if ($availableCredits < 1)
        <div class="f7-card f7-card-coral p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm font-semibold text-[var(--f7-coral-ink)]">
            <span>{{ $selectedOrg ? 'Pool kredit bersama organisasi ini habis. Pindahkan kredit di halaman Tim Editorial.' : 'Saldo kredit Anda habis. Isi ulang kuota untuk menjalankan audit forensik baru.' }}</span>
            <a href="{{ $selectedOrg ? route('team.workspace') : route('billing') }}" class="f7-btn-coral min-h-10 px-5 text-xs shrink-0">
                {{ $selectedOrg ? 'Kelola Pool Tim' : 'Isi Ulang Kuota' }}
            </a>
        </div>
    @endif

    @if ($errorMessage)
        <div class="f7-card f7-card-coral p-4 text-sm font-semibold text-[var(--f7-coral-ink)]" role="alert">
            {{ $errorMessage }}
        </div>
    @endif

    <form wire:submit="submit" class="f7-card f7-card-teal p-6 space-y-5">
        <div>
            <label for="manuscript-file" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Berkas Naskah (.pdf atau .docx, maks 15 MB)</label>
            <input
                id="manuscript-file"
                type="file"
                wire:model="manuscript"
                accept=".pdf,.docx"
                class="f7-input block w-full p-2 text-sm font-medium file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-extrabold file:bg-[#FFD23F] file:text-[#2C3E50] hover:file:bg-[#FFE47A]"
            >
            <div wire:loading wire:target="manuscript" class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1.5">
                Mengunggah berkas naskah sementara...
            </div>
            @if ($manuscript)
                <p class="text-xs font-bold text-[var(--f7-teal-ink)] mt-1.5 font-mono">Terpilih: {{ $manuscript->getClientOriginalName() }}</p>
            @endif
            @error('manuscript') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="manuscript_code" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Kode Naskah</label>
                <input
                    id="manuscript_code"
                    type="text"
                    wire:model="manuscript_code"
                    placeholder="Contoh: JTI-2026-042"
                    class="f7-input w-full min-h-11 px-3.5 text-sm font-mono font-semibold"
                >
                @error('manuscript_code') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="target_tier" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Target Indeksasi Jurnal</label>
                <select
                    id="target_tier"
                    wire:model="target_tier"
                    class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold"
                >
                    <option value="sinta_1_2">SINTA 1-2 (Kalibrasi ketat)</option>
                    <option value="sinta_3_6">SINTA 3-6</option>
                    <option value="scopus_q1_q2">Scopus Q1-Q2 (Kalibrasi ketat)</option>
                    <option value="scopus_q3_q4">Scopus Q3-Q4</option>
                </select>
                @error('target_tier') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="discipline" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Bidang Ilmu / Disiplin</label>
            <input
                id="discipline"
                type="text"
                wire:model="discipline"
                placeholder="Contoh: Sistem Informasi, Ilmu Kesehatan, Pendidikan Sains"
                class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold"
            >
            @error('discipline') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-2">
                <label for="journal_rubric_id" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Rubrik Evaluasi OJS</label>
                <select
                    id="journal_rubric_id"
                    wire:model="journal_rubric_id"
                    class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold"
                >
                    @foreach ($rubrics as $rubric)
                        <option value="{{ $rubric->id }}">
                            {{ $rubric->name }} {{ $rubric->is_system_preset ? '(Preset)' : '(Pribadi)' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="output_language" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Bahasa Laporan</label>
                <select
                    id="output_language"
                    wire:model="output_language"
                    class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold"
                >
                    <option value="id">Bahasa Indonesia</option>
                    <option value="en">English</option>
                </select>
            </div>
        </div>

        @if ($parent_session_id)
            <div class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-4 space-y-2">
                <label for="author_rebuttal_text" class="block text-sm font-extrabold text-[var(--f7-ink)]">
                    Surat Tanggapan / Rebuttal Penulis (Opsional)
                </label>
                <textarea
                    id="author_rebuttal_text"
                    wire:model="author_rebuttal_text"
                    rows="5"
                    placeholder="Tempel poin tanggapan penulis (response to reviewers) di sini agar sistem memverifikasi apakah klaim perbaikan benar-benar diterapkan di naskah revisi..."
                    class="f7-input w-full p-3 text-sm leading-relaxed"
                ></textarea>
                @error('author_rebuttal_text') <p class="text-xs font-bold text-[var(--f7-coral-ink)] mt-1">{{ $message }}</p> @enderror
            </div>
        @endif

        <div>
            <label for="retention_hours" class="block text-sm font-extrabold text-[var(--f7-ink)] mb-1.5">Jadwal Zero-Retention Auto-Purge</label>
            <select
                id="retention_hours"
                wire:model="retention_hours"
                class="f7-input w-full min-h-11 px-3.5 text-sm font-semibold"
            >
                <option value="24">Hapus otomatis setelah 24 jam</option>
                <option value="168">Hapus otomatis setelah 7 hari</option>
                <option value="720">Hapus otomatis setelah 30 hari</option>
            </select>
            <p class="text-xs font-medium text-[var(--f7-muted)] mt-1.5">
                Saat batas waktu terlewati, berkas fisik naskah dan teks mentah IMRaD dibersihkan sementara laporan akhir tetap tersimpan.
            </p>
        </div>

        <div class="pt-4 border-t-2 border-dashed border-[var(--f7-dashed)] flex flex-wrap items-center justify-end gap-3">
            <a href="{{ route('dashboard') }}" class="f7-btn-teal min-h-11 px-5 text-xs">
                Batal
            </a>
            <button
                type="submit"
                wire:loading.attr="disabled"
                @disabled($availableCredits < 1)
                class="f7-btn-gold min-h-11 px-6 text-xs"
            >
                <span wire:loading.remove wire:target="submit">Jalankan Audit Forensik (1 Kredit)</span>
                <span wire:loading wire:target="submit">Mengirim ke antrean...</span>
            </button>
        </div>
    </form>
</div>
