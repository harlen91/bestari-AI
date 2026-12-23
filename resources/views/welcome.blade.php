@php
    $seoSiteUrl = rtrim((string) config('seo.site_url', url('/')), '/');
    $offers = $plans->map(fn ($plan): array => [
        '@type' => 'Offer',
        'name' => $plan->name,
        'price' => (string) $plan->price_idr,
        'priceCurrency' => 'IDR',
        'availability' => 'https://schema.org/InStock',
        'url' => $seoSiteUrl.'/register',
    ])->values()->all();

    $jsonLd = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                'name' => 'Bestari.ai',
                'url' => $seoSiteUrl,
                'logo' => $seoSiteUrl.'/apple-touch-icon.png',
            ],
            [
                '@type' => 'WebSite',
                'name' => 'Bestari.ai',
                'url' => $seoSiteUrl,
                'inLanguage' => 'id-ID',
            ],
            [
                '@type' => 'SoftwareApplication',
                'name' => 'Bestari.ai',
                'applicationCategory' => 'EducationalApplication',
                'operatingSystem' => 'Web',
                'url' => $seoSiteUrl,
                'description' => config('seo.default_description'),
                'offers' => $offers,
            ],
        ],
    ];
@endphp
<x-guest-layout>
    <x-slot:title>Bestari.ai: Co-Pilot Mitra Bestari OJS untuk Jurnal SINTA &amp; Scopus</x-slot:title>
    <x-slot:description>Asisten telaah forensik naskah ilmiah berbasis kutipan langsung untuk mitra bestari dan editor jurnal OJS (SINTA 1-6 dan Scopus Q1-Q4). Lengkap dengan Audit Revisi R2, Batch Desk-Eval, dan ekspor DOCX/PDF serta rekap BKD.</x-slot:description>
    <x-slot:structuredData>
        <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    </x-slot:structuredData>

    {{-- Flip7 Teal Gradient Hero Banner --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-8 sm:pt-10 sm:pb-12">
        <div class="rounded-3xl bg-gradient-to-br from-[#177873] via-[#1E8C86] to-[#2BA8A2] p-6 sm:p-10 lg:p-12 f7-shadow-teal">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                <div class="lg:col-span-7 space-y-5 text-white">
                    <div class="ml-2.5">
                        <span class="f7-ribbon">SINTA 1-6 &amp; Scopus Q1-Q4</span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-[1.12] text-white">
                        Audit forensik naskah ilmiah berbasis kutipan langsung.
                    </h1>

                    <p class="text-sm sm:text-base lg:text-lg leading-relaxed text-white/90 max-w-2xl font-medium">
                        Bestari.ai membantu mitra bestari dan editor jurnal OJS memeriksa konsistensi klaim terhadap bukti, replikabilitas metodologi, serta kemutakhiran sitasi dalam satu ruang kerja terpisah. Setiap temuan wajib menyertakan kutipan persis dari naskah.
                    </p>

                    <div class="pt-2 flex flex-col sm:flex-row gap-3">
                        <a href="{{ route('register') }}" class="f7-btn-gold min-h-12 px-6 text-sm whitespace-nowrap">
                            Buat Akun Reviewer (2 Kredit Uji Coba)
                        </a>
                        <a href="{{ route('login') }}" class="f7-bounce inline-flex items-center justify-center min-h-12 px-6 rounded-full bg-black/25 border-2 border-white/40 text-white text-sm font-bold hover:bg-black/35 whitespace-nowrap">
                            Masuk ke Workbench
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <article class="f7-card f7-card-gold p-5 sm:p-6 space-y-4">
                        <div class="border-b-2 border-dashed border-[var(--f7-dashed)] pb-3 flex flex-wrap items-center justify-between gap-2">
                            <span class="font-mono text-[11px] font-extrabold tracking-wider text-[var(--f7-muted)] uppercase">Contoh Struktur Temuan</span>
                            <span class="rounded-full bg-[#FFE47A] text-[#2C3E50] border border-[#E6B800] px-2.5 py-0.5 font-mono text-[11px] font-extrabold">claim_evidence</span>
                        </div>

                        <p class="font-mono text-xs font-bold text-[var(--f7-teal-ink)]">Bagian: results_discussion</p>

                        <blockquote class="font-serif italic text-sm sm:text-base leading-relaxed text-[var(--f7-ink)] bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] px-4 py-3 rounded-2xl">
                            <mark class="bestari-highlight">Model yang diusulkan mengungguli seluruh metode terdahulu secara signifikan</mark> pada dataset lokal tanpa menyertakan nilai uji statistik maupun interval kepercayaan.
                        </blockquote>

                        <dl class="space-y-3 text-sm">
                            <div>
                                <dt class="font-extrabold text-[var(--f7-ink)]">Analisis Forensik</dt>
                                <dd class="text-[var(--f7-muted)] font-medium mt-0.5 leading-relaxed">
                                    Klaim keunggulan signifikan tidak didukung oleh uji hipotesis (seperti Wilcoxon atau paired t-test) pada bagian hasil.
                                </dd>
                            </div>
                            <div>
                                <dt class="font-extrabold text-[var(--f7-ink)]">Saran Komentar OJS</dt>
                                <dd class="text-[var(--f7-muted)] font-medium mt-0.5 leading-relaxed">
                                    Mohon lampirkan hasil uji signifikansi statistik dan perbandingan baseline pada pembagian data yang identik.
                                </dd>
                            </div>
                        </dl>

                        <p class="pt-3 border-t-2 border-dashed border-[var(--f7-dashed)] text-xs font-medium text-[var(--f7-muted)]">
                            Ilustrasi format keluaran sistem. Isi aktual selalu berasal dari naskah yang diunggah.
                        </p>
                    </article>
                </div>
            </div>
        </div>
    </section>

    {{-- 5-Stage Forensic Pipeline Section --}}
    <section id="cara-kerja" class="scroll-mt-24 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
        <div class="f7-card f7-card-teal p-6 sm:p-8 space-y-6">
            <div class="f7-section-title flex flex-col md:flex-row md:items-end justify-between gap-3">
                <div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold">Alur kerja lima tahap sebelum laporan diekspor</h2>
                    <p class="mt-1.5 text-sm font-medium text-[var(--f7-muted)] max-w-2xl">
                        Proses berjalan asinkron melalui antrean database agar Anda tetap mengendalikan keputusan akhir sebelum mengunggah ke OJS.
                    </p>
                </div>
                <span class="rounded-full bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] px-3.5 py-1 font-mono text-xs font-extrabold text-[var(--f7-teal-ink)] whitespace-nowrap shrink-0 self-start md:self-auto">
                    5 Tahap Terukur
                </span>
            </div>

            <ol class="space-y-3.5">
                @foreach ([
                    ['01', 15, 'Ekstraksi IMRaD', 'f7-rank-1', 'Membaca berkas <code class="font-mono text-xs">.pdf</code> atau <code class="font-mono text-xs">.docx</code> termasuk tabel hasil, lalu memetakannya ke bagian Abstrak, Pendahuluan, Metodologi, Hasil &amp; Pembahasan, Kesimpulan, dan Daftar Pustaka.'],
                    ['02', 40, 'Audit Klaim &amp; Kebaruan', 'f7-rank-2', 'Membandingkan klaim di Abstrak dan Pendahuluan terhadap bukti aktual di Hasil. Untuk target SINTA 1-2 dan Scopus Q1-Q2, klaim kebaruan yang hanya mengganti dataset atau lokasi ditandai secara ketat.'],
                    ['03', 65, 'Audit Metodologi', 'f7-rank-3', 'Memeriksa kelengkapan parameter, potensi kebocoran data, keadilan pembanding, serta keberadaan uji statistik atau studi ablasi dengan batas maksimal satu temuan apresiasi.'],
                    ['04', 85, 'Audit Sitasi 2022-2026', 'f7-rank-other', 'Menghitung rasio rujukan lima tahun terakhir secara deterministik dari daftar pustaka, mendeteksi ketimpangan klaim mutakhir, tanpa melakukan verifikasi DOI eksternal di luar naskah.'],
                    ['05', 100, 'Sintesis &amp; Zero-Retention', 'f7-rank-1', 'Mengompilasi draf skor rubrik OJS, Comments to Author, dan Confidential Comments to Editor. Naskah asli dapat dihapus otomatis dari server kapan saja sambil mempertahankan laporan akhir <code class="font-mono text-xs">.docx</code>.'],
                ] as [$step, $pct, $heading, $badgeClass, $description])
                    <li class="rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] p-4 sm:p-5 grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
                        <div class="md:col-span-4 flex items-center gap-3">
                            <span class="f7-rank-badge {{ $badgeClass }}" aria-hidden="true">{{ $step }}</span>
                            <div class="min-w-0">
                                <h3 class="text-base font-extrabold text-[var(--f7-ink)]">{!! $heading !!}</h3>
                                <span class="font-mono text-xs font-bold text-[var(--f7-teal-ink)]">Progres {{ $pct }}%</span>
                            </div>
                        </div>
                        <div class="md:col-span-5">
                            <p class="text-sm font-medium text-[var(--f7-muted)] leading-relaxed">{!! $description !!}</p>
                        </div>
                        <div class="md:col-span-3 space-y-1.5">
                            <div class="flex justify-between text-[11px] font-mono font-bold text-[var(--f7-muted)]">
                                <span>TAHAP {{ $step }}</span>
                                <span class="text-[var(--f7-teal-ink)]">{{ $pct }}%</span>
                            </div>
                            <div class="f7-progress-track">
                                <div class="f7-progress-fill" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Core Capabilities Section --}}
    <section id="fitur" class="scroll-mt-24 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-6">
        <div class="f7-section-title flex flex-col md:flex-row md:items-end justify-between gap-3">
            <div>
                <h2 class="text-2xl sm:text-3xl font-extrabold">Kapabilitas utama untuk mitra bestari dan editor OJS</h2>
                <p class="mt-1.5 text-sm font-medium text-[var(--f7-muted)] max-w-2xl">
                    Dirancang untuk mempercepat pekerjaan teknis telaah tanpa mengambil alih keputusan editorial reviewer.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ([
                ['f7-card-teal', 'Audit Revisi Putaran ke-2', 'Bandingkan naskah revisi dan surat tanggapan penulis terhadap temuan putaran sebelumnya dengan status Terselesaikan, Parsial, atau Belum Selesai.'],
                ['f7-card-gold', 'Pemeriksa Sitasi Deterministik', 'Deteksi sitasi yatim di dalam teks dan daftar pustaka yang tidak pernah disitir untuk format IEEE maupun APA tanpa biaya token LLM.'],
                ['f7-card-sky', 'Batch Desk-Eval OJS (0 Kredit)', 'Skrining 1 hingga 10 naskah sekaligus untuk kelengkapan IMRaD, rasio sitasi lima tahun terakhir, dan rekomendasi awal Desk Reject atau Lanjut Peer-Review.'],
                ['f7-card-teal', 'Ekspor DOCX, PDF & Rekap BKD', 'Unduh laporan reviu siap unggah ke OJS, salin satu klip format OJS 3.x, serta cetak log bukti kegiatan mitra bestari per semester untuk BKD/LKD.'],
                ['f7-card-gold', 'Workspace Tim Editorial B2B', 'Kelola pool kredit bersama untuk satu jurnal atau LPPM, rubrik evaluasi bersama, serta pembagian peran Chief Editor, Section Editor, dan Reviewer.'],
                ['f7-card-sky', 'Zero-Retention & Kwitansi LPPM', 'Hapus permanen berkas naskah rahasia setelah telaah selesai, dan unduh kwitansi pembayaran resmi bernomor untuk klaim reimbursement institusi.'],
            ] as [$tone, $heading, $body])
                <article class="f7-card {{ $tone }} p-5 space-y-2">
                    <h3 class="text-base font-extrabold text-[var(--f7-ink)]">{{ $heading }}</h3>
                    <p class="text-sm font-medium text-[var(--f7-muted)] leading-relaxed">{{ $body }}</p>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Dynamic Subscription Plans Section --}}
    <section id="paket" class="scroll-mt-24 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-6">
        <div class="f7-section-title flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <h2 class="text-2xl sm:text-3xl font-extrabold">Paket kuota dan langganan</h2>
                <p class="mt-1.5 text-sm font-medium text-[var(--f7-muted)] max-w-2xl">
                    Seluruh paket dikelola secara dinamis dari panel administrator dan dibayar melalui Midtrans Snap (QRIS, Virtual Account, e-wallet).
                </p>
            </div>
            <span class="rounded-full bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] px-4 py-1.5 font-mono text-xs font-extrabold text-[var(--f7-teal-ink)] whitespace-nowrap shrink-0 self-start md:self-auto">
                Gratis 2 kredit uji coba
            </span>
        </div>

        @if ($plans->isEmpty())
            <div class="f7-card f7-card-teal p-8 text-center text-sm font-semibold text-[var(--f7-muted)]">
                Belum ada paket aktif yang dipublikasikan saat ini.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-stretch">
                @foreach ($plans as $plan)
                    <article class="f7-card {{ $plan->is_featured ? 'f7-card-gold' : 'f7-card-teal' }} p-6 flex flex-col">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="text-xl font-extrabold text-[var(--f7-ink)]">{{ $plan->name }}</h3>
                                <p class="text-xs font-mono font-bold text-[var(--f7-muted)] mt-1">{{ $plan->durationLabel() }}</p>
                            </div>
                            @if ($plan->is_featured)
                                <span class="rounded-full bg-gradient-to-r from-[#FFD23F] to-[#E6B800] text-[#2C3E50] text-xs font-extrabold px-3 py-1 f7-shadow-gold shrink-0">
                                    Direkomendasikan
                                </span>
                            @endif
                        </div>

                        <div class="mt-5 pb-5 border-b-2 border-dashed border-[var(--f7-dashed)]">
                            <p class="font-mono text-3xl font-extrabold text-[var(--f7-ink)] tracking-tight">{{ $plan->formattedPrice() }}</p>
                            <p class="text-sm font-extrabold text-[var(--f7-teal-ink)] mt-1">
                                {{ $plan->credits_included }} kuota telaah naskah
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

                        <a
                            href="{{ auth()->check() ? route('billing') : route('register') }}"
                            class="mt-6 w-full min-h-12 px-5 text-sm {{ $plan->is_featured ? 'f7-btn-gold' : 'f7-btn-teal' }}"
                        >
                            Pilih {{ $plan->name }}
                        </a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</x-guest-layout>
