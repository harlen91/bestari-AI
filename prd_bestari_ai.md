# PRD: Bestari.ai — Forensic Peer-Review Co-Pilot Workbench (MVP v1.0)

## 1. Informasi Produk & Aturan Eksekusi Agent
- **Nama Produk:** Bestari.ai
- **Tagline:** Co-Pilot Cerdas Mitra Bestari (SINTA 1–6 & Scopus Q1–Q4)
- **Tipe Produk:** Micro-SaaS Berbasis Web (B2C Dosen/Reviewer & B2B Pengelola Jurnal OJS)
- **Masalah Utama:** Mitra bestari (reviewer) menghabiskan 2–3 jam per naskah untuk memverifikasi konsistensi klaim-bukti, kelayakan metodologi, kemutakhiran sitasi, serta menulis komentar terstruktur sesuai form OJS.
- **Solusi:** Split-screen workbench berbasis bukti kutipan langsung (*verbatim-anchored*) yang mengaudit naskah PDF/DOCX secara asinkron melalui *multi-prompt forensic pipeline*, dilengkapi manajemen paket berlangganan dinamis via Midtrans dan kontrol *human-in-the-loop* penuh sebelum ekspor.
- **Aturan Anti-Slop (Strict Engineering Guardrails):**
  1. Dilarang menulis kode placeholder (`// TODO`, `// implement later`, `...`) di seluruh file migrasi, service, job, controller webhook, maupun komponen Livewire.
  2. Dilarang menghasilkan ulasan generik tanpa rujukan bagian naskah. Setiap temuan AI wajib menyertakan `verbatim_quote` (kutipan persis 1–2 kalimat dari naskah).
  3. Wajib menerapkan *Zero-Retention Mode*: naskah rahasia (*confidential manuscript*) dapat dihapus otomatis (*auto-purge*) dari disk lokal dan database SQLite sambil mempertahankan laporan reviu final.

---

## 2. Arsitektur Stack & Konfigurasi Environment
- **Backend Framework:** Laravel 12 (PHP 8.4)
- **Frontend UI:** Livewire v3 + Alpine.js + Tailwind CSS (Split-screen layout & Admin Panel, tanpa SPA framework eksternal)
- **Database:** SQLite (`database/database.sqlite`) dengan WAL Mode & Busy Timeout
- **Queue Driver:** `database` (tabel `jobs` pada SQLite)
- **Document Parsing:** `smalot/pdfparser` (untuk `.pdf`) dan `phpoffice/phpword` (untuk `.docx`)
- **Document Export:** `phpoffice/phpword` (ekspor laporan `.docx`)
- **LLM Gateway:** SumoPod API (OpenAI-compatible REST API via `Illuminate\Support\Facades\Http`)
- **Payment Gateway:** Midtrans Snap API (QRIS, Virtual Account, GoPay/ShopeePay via REST API `Illuminate\Support\Facades\Http` tanpa bergantung SDK usang)

### 2.1 Konfigurasi `.env`
```env
DB_CONNECTION=sqlite
QUEUE_CONNECTION=database

SUMOPOD_BASE_URL=https://api.sumopod.com/v1
SUMOPOD_API_KEY=your_sumopod_api_key
SUMOPOD_MODEL_FAST=gemini-2.5-flash
SUMOPOD_MODEL_REASONING=deepseek-v4.1-flash:netra

MIDTRANS_IS_PRODUCTION=false
MIDTRANS_MERCHANT_ID=your_merchant_id
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxx
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxx
```

### 2.2 Konfigurasi `config/services.php`
Tambahkan konfigurasi `sumopod` dan `midtrans`:
```php
'sumopod' => [
    'base_url' => env('SUMOPOD_BASE_URL', 'https://api.sumopod.com/v1'),
    'api_key' => env('SUMOPOD_API_KEY'),
    'model_fast' => env('SUMOPOD_MODEL_FAST', 'gemini-2.5-flash'),
    'model_reasoning' => env('SUMOPOD_MODEL_REASONING', 'deepseek-v4.1-flash:netra'),
],

'midtrans' => [
    'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
    'merchant_id' => env('MIDTRANS_MERCHANT_ID'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),
    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'snap_url' => env('MIDTRANS_IS_PRODUCTION', false)
        ? 'https://app.midtrans.com/snap/v1/transactions'
        : 'https://app.sandbox.midtrans.com/snap/v1/transactions',
    'snap_js_url' => env('MIDTRANS_IS_PRODUCTION', false)
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js',
],
```

### 2.3 Konfigurasi SQLite Concurrency (`app/Providers/AppServiceProvider.php`)
Wajib dieksekusi di dalam `boot()` agar Livewire polling (`wire:poll`), webhook Midtrans, dan Laravel Queue Worker tidak memicu galat `database is locked`:
```php
if (config('database.default') === 'sqlite') {
    \Illuminate\Support\Facades\DB::statement('PRAGMA journal_mode = WAL;');
    \Illuminate\Support\Facades\DB::statement('PRAGMA synchronous = NORMAL;');
    \Illuminate\Support\Facades\DB::statement('PRAGMA busy_timeout = 5000;');
    \Illuminate\Support\Facades\DB::statement('PRAGMA foreign_keys = ON;');
}
```

---

## 3. Sistem Role & Paket Berlangganan Dinamis

### 3.1 Role Pengguna (`users.role`)
1. **`super_admin`**:
   - Mengelola paket berlangganan dinamis (CRUD harga, kuota kredit, masa aktif, fitur paket, status aktif/nonaktif, dan urutan tampil).
   - Memantau metrik pendapatan (*Gross Revenue*, transaksi berhasil/pending/gagal), total pengguna, dan penggunaan token/audit AI.
   - Mengelola daftar pengguna (ubah role, tambah/kurangi kredit manual untuk kompensasi/promo, suspend akun).
   - Mengelola preset rubrik jurnal sistem (`journal_rubrics` dengan `is_system_preset = true`).
2. **`subscriber`** (Default untuk seluruh pendaftar baru):
   - Mendapatkan kredit uji coba gratis (`2` kredit) saat registrasi.
   - Dapat membeli paket berlangganan/kuota melalui Midtrans Snap.
   - Mengakses Workbench telaah naskah, manajemen rubrik pribadi, riwayat transaksi, dan *auto-purge* naskah.

### 3.2 Paket Berlangganan Dinamis (`subscription_plans`)
Seluruh paket disimpan di tabel `subscription_plans` sehingga Super Admin dapat menambah, mengubah harga, atau menonaktifkan paket kapan saja tanpa mengubah kode. Sistem mendukung dua tipe penagihan:
- `recurring_days` (`30` hari / `365` hari): Menambahkan kuota kredit bulanan/tahunan dan memperpanjang masa aktif status langganan (`subscription_expires_at`).
- `topup_quota` (`0` hari / tanpa kedaluwarsa): Menambahkan kuota kredit permanen (*pay-as-you-go*) bagi reviewer yang tidak rutin setiap bulan.

#### Preset Paket Awal (Ditanam via `DatabaseSeeder`):
| Kode Paket | Nama Paket | Tipe | Harga (IDR) | Kuota Kredit | Masa Aktif | Target Pengguna & Fitur |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `starter-pack` | **Paket Uji Coba / Eceran** | `topup_quota` | `29.000` | `3` Naskah | Tanpa Batas | Reviewer pemula; audit SINTA & Scopus; ekspor `.docx`. |
| `bestari-pro` | **Mitra Bestari Pro** *(Popular)* | `recurring_days` | `79.000` | `12` Naskah | `30` Hari | Dosen reviewer aktif; prioritas model reasoning; custom rubrik OJS; auto-purge otomatis. |
| `editorial-board` | **Dewan Editorial / LPPM** | `recurring_days` | `249.000` | `50` Naskah | `30` Hari | Pengelola jurnal OJS (SINTA 1–6) untuk *desk evaluation* massal & standardisasi laporan reviewer. |

---

## 4. Skema Database & Migrasi Lengkap (SQLite)

### 4.1 Modifikasi Tabel `users`
Tambahkan kolom pada migrasi `users`:
- `role` (`string(20)`, default: `'subscriber'`) — `super_admin` atau `subscriber`
- `review_credits` (`integer`, default: `2`) — Sisa kuota telaah naskah
- `subscription_plan_id` (`foreignId`, nullable, `nullOnDelete`) — Paket terakhir yang aktif
- `subscription_expires_at` (`timestamp`, nullable) — Masa aktif paket langganan berkala
- `preferred_language` (`string(5)`, default: `'id'`) — `id` atau `en`
- `is_active` (`boolean`, default: `true`)

### 4.2 File Migrasi Utama (`database/migrations/2026_12_21_000001_create_bestari_tables.php`)
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('billing_type')->default('recurring_days'); // recurring_days, topup_quota
            $table->unsignedInteger('price_idr');
            $table->unsignedInteger('credits_included');
            $table->unsignedInteger('duration_days')->default(30); // 0 jika topup_quota
            $table->json('features_list'); // ["12 Kuota Telaah", "Audit SINTA & Scopus", "Ekspor DOCX"]
            $table->string('allowed_tiers')->default('all'); // all, sinta_only
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('order_id')->unique(); // Format: BST-{TIMESTAMP}-{RANDOM}
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('gross_amount');
            $table->string('status')->default('pending'); // pending, paid, expired, failed, cancelled
            $table->string('payment_type')->nullable(); // qris, bank_transfer, gopay, dll
            $table->string('snap_token')->nullable();
            $table->string('snap_redirect_url')->nullable();
            $table->json('midtrans_payload')->nullable(); // Menyimpan notifikasi webhook terakhir
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('journal_rubrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('tier_category'); // sinta_1_2, sinta_3_6, scopus_q1_q2, scopus_q3_q4
            $table->string('discipline')->default('general');
            $table->json('criteria_schema');
            $table->boolean('is_system_preset')->default(false);
            $table->timestamps();
        });

        Schema::create('review_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('journal_rubric_id')->nullable()->constrained()->nullOnDelete();
            $table->string('manuscript_code');
            $table->string('file_path')->nullable();
            $table->string('target_tier'); // sinta_1_2, sinta_3_6, scopus_q1_q2, scopus_q3_q4
            $table->string('discipline');
            $table->string('output_language', 5)->default('id'); // id, en
            $table->string('status')->default('queued'); // queued, parsing, auditing, completed, failed
            $table->unsignedTinyInteger('progress_percentage')->default(0);
            $table->string('current_stage_label')->nullable();
            $table->text('error_message')->nullable();
            $table->string('final_recommendation')->nullable(); // accept, minor, major, reject
            $table->timestamp('purge_at')->nullable();
            $table->timestamp('purged_at')->nullable();
            $table->timestamps();
        });

        Schema::create('manuscript_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('review_session_id')->constrained()->cascadeOnDelete();
            $table->string('section_name'); // abstract, introduction, methods, results_discussion, conclusion, references
            $table->longText('raw_text');
            $table->json('extracted_metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('forensic_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('review_session_id')->constrained()->cascadeOnDelete();
            $table->string('pillar'); // claim_evidence, novelty, methodology, citation, editorial
            $table->string('severity'); // critical, major, minor, praise
            $table->string('section_reference');
            $table->text('verbatim_quote')->nullable();
            $table->text('forensic_analysis');
            $table->text('suggested_comment');
            $table->boolean('is_included_in_report')->default(true);
            $table->timestamps();
        });

        Schema::create('review_outputs', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('review_session_id')->constrained()->cascadeOnDelete();
            $table->json('rubric_scores')->nullable();
            $table->longText('comments_to_author')->nullable();
            $table->longText('confidential_to_editor')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_outputs');
        Schema::dropIfExists('forensic_findings');
        Schema::dropIfExists('manuscript_chunks');
        Schema::dropIfExists('review_sessions');
        Schema::dropIfExists('journal_rubrics');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('subscription_plans');
    }
};
```

---

## 5. Integrasi Midtrans Snap & Webhook Security

### 5.1 `App\Services\MidtransService`
1. **`createSnapTransaction(User $user, SubscriptionPlan $plan): PaymentTransaction`:**
   - Membuat record `PaymentTransaction` dengan `order_id = 'BST-' . time() . '-' . Str::upper(Str::random(5))` dan `status = 'pending'`.
   - Mengirim `POST` ke `config('services.midtrans.snap_url')` dengan Basic Auth (`base64_encode($serverKey . ':')`).
   - Payload wajib menyertakan:
     - `transaction_details`: `['order_id' => $tx->order_id, 'gross_amount' => $plan->price_idr]`
     - `item_details`: `[['id' => $plan->slug, 'price' => $plan->price_idr, 'quantity' => 1, 'name' => $plan->name]]`
     - `customer_details`: `['first_name' => $user->name, 'email' => $user->email]`
   - Menyimpan `snap_token` dan `snap_redirect_url` ke database.
2. **`handleWebhookNotification(array $payload): void`:**
   - **Verifikasi Signature Key Wajib:**
     ```php
     $expectedSignature = hash('sha512',
         $payload['order_id'] .
         $payload['status_code'] .
         $payload['gross_amount'] .
         config('services.midtrans.server_key')
     );
     abort_unless(hash_equals($expectedSignature, $payload['signature_key'] ?? ''), 403, 'Invalid Midtrans Signature');
     ```
   - **Idempotency Guard:** Jika `PaymentTransaction->status === 'paid'`, hentikan proses segera (`return`) agar kredit tidak ditambahkan dua kali saat Midtrans mengirim ulang notifikasi.
   - **Eksekusi Transaksi (`DB::transaction`):**
     - Jika `transaction_status` bernilai `'settlement'` atau (`'capture'` dengan `fraud_status === 'accept'`):
       - Ubah status transaksi menjadi `'paid'`, simpan `payment_type` dan `paid_at = now()`.
       - Tambahkan `$plan->credits_included` ke `$user->review_credits`.
       - Jika `$plan->billing_type === 'recurring_days'`, perbarui `$user->subscription_plan_id = $plan->id` dan perpanjang `$user->subscription_expires_at` (`max(now(), $user->subscription_expires_at)->addDays($plan->duration_days)`).
     - Jika `'expire'`, `'cancel'`, atau `'deny'`: ubah status transaksi menjadi `'expired'` atau `'failed'`.

### 5.2 Endpoint Webhook (`routes/web.php`)
- `POST /webhooks/midtrans` $\rightarrow$ `App\Http\Controllers\MidtransWebhookController@handle`
- **Wajib dikecualikan dari CSRF Protection** pada `bootstrap/app.php`:
  ```php
  $middleware->validateCsrfTokens(except: [
      'webhooks/midtrans',
  ]);
  ```

---

## 6. Spesifikasi `SumoPodClient` & Multi-Prompt Forensic Pipeline

### 6.1 `App\Services\SumoPodClient`
- Mengirim permintaan `POST` ke `config('services.sumopod.base_url') . '/chat/completions'` dengan `Http::withToken($apiKey)->timeout(90)->retry(2, 1000)`.
- Payload wajib menyertakan `temperature => 0.1` dan `response_format => ['type' => 'json_object']`.
- Mem-parse `choices[0].message.content` dengan `json_decode($content, true, 512, JSON_THROW_ON_ERROR)`.

### 6.2 Pipeline Pemrosesan (`Bus::chain`)
Sebelum dispatch job, sistem memastikan `$user->review_credits >= 1`, mengurangi `1` kredit secara atomik (`DB::transaction`), dan menjalankan 5 job berurutan (mengembalikan `1` kredit secara otomatis di method `failed()` jika job gagal permanen):

1. **`ParseManuscriptJob` (Progress: 15%):**
   - Mengekstrak teks mentah dari `.pdf` atau `.docx` dan memecahnya ke `manuscript_chunks` (`abstract`, `introduction`, `methods`, `results_discussion`, `conclusion`, `references`).
2. **`AuditClaimEvidenceJob` (Progress: 40%, Model: `SUMOPOD_MODEL_REASONING`):**
   - Mengaudit kesesuaian klaim di Abstrak/Pendahuluan dengan bukti aktual di Hasil/Kesimpulan. Setiap temuan wajib menyertakan `verbatim_quote` (kutipan persis 1–2 kalimat dari naskah). Kalibrasi ketat untuk `sinta_1_2` / `scopus_q1_q2` (menolak novelty yang hanya ganti dataset/lokasi tanpa kontribusi metodologis).
3. **`AuditMethodologyJob` (Progress: 65%, Model: `SUMOPOD_MODEL_REASONING`):**
   - Memeriksa replikabilitas prosedur, kelengkapan parameter, potensi kebocoran data (*data leakage*), keadilan *baseline*, uji statistik/ablation, dan kedalaman interpretasi tabel. Maksimal 1 temuan `severity: "praise"`.
4. **`AuditCitationSotaJob` (Progress: 85%, Model: `SUMOPOD_MODEL_FAST`):**
   - Menghitung estimasi rasio referensi 5 tahun terakhir (2022–2026), mendeteksi *citation stuffing*, dan ketimpangan klaim *state-of-the-art*. Dilarang memverifikasi DOI eksternal di luar teks input.
5. **`SynthesizeReviewReportJob` (Progress: 100%, Model: `SUMOPOD_MODEL_FAST`):**
   - Mengompilasi temuan menjadi JSON berisi `recommended_decision` (`accept | minor | major | reject`), `rubric_scores`, `comments_to_author` (Markdown terstruktur), dan `confidential_to_editor`.

---

## 7. Spesifikasi Antarmuka & Dashboard (Livewire v3)

### 7.1 Routing & Middleware (`routes/web.php`)
- **Middleware `EnsureUserIsSuperAdmin`:** Memeriksa `auth()->check() && auth()->user()->role === 'super_admin'`, jika tidak kembalikan `403`.
- **Rute Super Admin (`/admin/*`, middleware `['auth', 'super_admin']`):**
  - `GET /admin/dashboard` $\rightarrow$ `App\Livewire\Admin\AdminDashboard`
  - `GET /admin/plans` $\rightarrow$ `App\Livewire\Admin\ManageSubscriptionPlans`
  - `GET /admin/users` $\rightarrow$ `App\Livewire\Admin\ManageUsers`
  - `GET /admin/transactions` $\rightarrow$ `App\Livewire\Admin\TransactionLogs`
  - `GET /admin/rubrics` $\rightarrow$ `App\Livewire\Admin\ManageSystemRubrics`
- **Rute Subscriber / Reviewer (middleware `['auth', 'verified']`):**
  - `GET /dashboard` $\rightarrow$ `App\Livewire\Subscriber\Dashboard`
  - `GET /billing` $\rightarrow$ `App\Livewire\Subscriber\BillingPlans`
  - `GET /reviews/create` $\rightarrow$ `App\Livewire\Subscriber\CreateReviewSession`
  - `GET /reviews/{session}` $\rightarrow$ `App\Livewire\Subscriber\ReviewWorkbench`
  - `GET /reviews/{session}/export-docx` $\rightarrow$ `App\Http\Controllers\ExportReviewController`

### 7.2 Dashboard Super Admin (`App\Livewire\Admin\*`)
1. **`AdminDashboard`:**
   - KPI Cards: Total Pendapatan Bulan Ini (IDR), Total Transaksi Sukses, Total Pengguna Aktif, dan Total Naskah Diaudit.
   - Tabel 10 transaksi Midtrans terbaru dan 10 sesi audit terbaru.
2. **`ManageSubscriptionPlans` (CRUD Paket Dinamis):**
   - Tabel daftar seluruh `subscription_plans` dengan toggle cepat `is_active` dan `is_featured`.
   - Modal form Tambah/Edit Paket: `name`, `slug`, `description`, `billing_type` (`recurring_days` / `topup_quota`), `price_idr`, `credits_included`, `duration_days`, dynamic input list untuk `features_list` (tambah/hapus poin fitur), dan `sort_order`.
3. **`ManageUsers`:**
   - Pencarian user berdasarkan nama/email, filter berdasarkan `role`.
   - Aksi cepat: Modal **Adjust Kredit Manual** (menambah/mengurangi `review_credits` beserta catatan alasan), ubah `role` (`subscriber` $\leftrightarrow$ `super_admin`), dan toggle status `is_active`.
4. **`TransactionLogs`:**
   - Filter transaksi berdasarkan status (`all`, `paid`, `pending`, `expired`, `failed`), pencarian `order_id`, serta modal detail JSON `midtrans_payload` untuk audit pembayaran.

### 7.3 Dashboard Subscriber & Billing (`App\Livewire\Subscriber\*`)
1. **`Subscriber\Dashboard`:**
   - Banner informasi sisa `review_credits`, status paket aktif & tanggal kedaluwarsa (`subscription_expires_at`), serta tombol CTA **"Beli Kuota / Upgrade Paket"** jika kredit menipis (`<= 1`).
   - Tabel riwayat `review_sessions` milik user dengan tombol **Buka Workbench** dan **Purge Naskah**.
2. **`Subscriber\BillingPlans`:**
   - Menampilkan kartu paket aktif dari `SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get()`.
   - Mengklik **"Pilih Paket"** memanggil action Livewire yang menjalankan `MidtransService::createSnapTransaction()`, lalu mengirim event browser `$this->dispatch('open-midtrans-snap', snapToken: $tx->snap_token)` agar script `window.snap.pay(snapToken)` terbuka langsung tanpa reload halaman.
   - Di bawah daftar paket, tampilkan tabel **Riwayat Pembayaran Saya** (`payment_transactions` milik user) beserta status pembayaran.
3. **`Subscriber\ReviewWorkbench`:**
   - Layout **Split-Screen (45% Kiri / 55% Kanan)**:
     - **Panel Kiri:** Inspector teks per bagian IMRaD dengan fitur pencarian & highlight kalimat (`<mark>`) saat tombol *"Lihat di Naskah"* diklik dari panel kanan.
     - **Panel Kanan:**
       - *Tab 1 (Temuan Forensik):* Filter severity, kotak `verbatim_quote`, editor komentar auto-save (`wire:model.blur`), checkbox `is_included_in_report`, dan form tambah catatan manual.
       - *Tab 2 (Rubrik & Form OJS):* Input skor per kriteria, textarea justifikasi, dan tombol *Copy* per kriteria.
       - *Tab 3 (Laporan Final & Ekspor):* Tombol *Kompilasi Ulang dari Temuan Terpilih*, editor *Comments to Author*, editor *Confidential Comments to Editor*, tombol *Copy*, dan tombol **Unduh Laporan (.DOCX)**.

---

## 8. Seeder & Scheduled Tasks Wajib
1. **`DatabaseSeeder`:**
   - Membuat 1 akun Super Admin: `admin@bestari.ai` / `password` (`role = 'super_admin'`, `review_credits = 999`).
   - Membuat 1 akun Demo Subscriber: `reviewer@bestari.ai` / `password` (`role = 'subscriber'`, `review_credits = 5`).
   - Menanam 3 paket awal di `subscription_plans` (`starter-pack` Rp29.000, `bestari-pro` Rp79.000, `editorial-board` Rp249.000).
   - Menanam 3 preset rubrik jurnal sistem di `journal_rubrics` (SINTA 1–6 Arjuna, Scopus Q1–Q2 IEEE/Elsevier, Scopus Q3–Q4 Applied).
2. **Scheduled Command (`app/Console/Commands/PurgeExpiredManuscripts.php`):**
   - Didaftarkan di `routes/console.php` (`Schedule::command('bestari:purge-manuscripts')->hourly();`).
   - Menghapus file fisik naskah dari `Storage::disk('private')` dan mengosongkan kolom `raw_text` pada `manuscript_chunks` untuk sesi yang melewati `purge_at`.

---

## 9. Acceptance Criteria (Verifikasi Akhir)
1. `php artisan migrate:fresh --seed` berhasil menanam akun `super_admin`, akun `subscriber`, 3 paket `subscription_plans`, dan 3 rubrik jurnal ke SQLite tanpa error.
2. Super Admin dapat menambah/mengubah harga paket di `/admin/plans`, dan perubahan langsung tampil secara dinamis di `/billing` milik Subscriber.
3. Klik tombol beli paket pada `/billing` berhasil menghasilkan `snap_token` Midtrans dan memunculkan popup Midtrans Snap JS; simulasi notifikasi webhook ke `/webhooks/midtrans` dengan `signature_key` valid otomatis mengubah status transaksi menjadi `paid` dan menambah `review_credits` user secara idempoten.
4. Pipeline 5 job audit berjalan lancar melalui `php artisan queue:work` di atas SQLite WAL mode tanpa galat `database is locked`, menghasilkan temuan dengan `verbatim_quote` dan laporan `.docx` siap unduh.