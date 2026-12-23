<?php

namespace Database\Seeders;

use App\Models\JournalRubric;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@bestari.ai'],
            [
                'name' => 'Administrator Bestari',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'review_credits' => 999,
                'preferred_language' => 'id',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'reviewer@bestari.ai'],
            [
                'name' => 'Dr. Reviewer Demo',
                'password' => Hash::make('password'),
                'role' => 'subscriber',
                'review_credits' => 5,
                'preferred_language' => 'id',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $plans = [
            [
                'slug' => 'starter-pack',
                'name' => 'Paket Uji Coba / Eceran',
                'description' => 'Kuota permanen untuk reviewer yang menelaah naskah secara berkala.',
                'billing_type' => 'topup_quota',
                'price_idr' => 29000,
                'credits_included' => 3,
                'duration_days' => 0,
                'features_list' => [
                    '3 kuota telaah naskah permanen',
                    'Audit standar SINTA 1-6 dan Scopus Q1-Q4',
                    'Rujukan kutipan langsung (verbatim quote)',
                    'Ekspor laporan siap OJS (.docx)',
                ],
                'allowed_tiers' => 'all',
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'bestari-pro',
                'name' => 'Mitra Bestari Pro',
                'description' => 'Paket bulanan untuk dosen reviewer aktif dengan kebutuhan rubrik OJS kustom.',
                'billing_type' => 'recurring_days',
                'price_idr' => 79000,
                'credits_included' => 12,
                'duration_days' => 30,
                'features_list' => [
                    '12 kuota telaah naskah per 30 hari',
                    'Prioritas model penalaran klaim dan metodologi',
                    'Rubrik evaluasi OJS pribadi tanpa batas',
                    'Zero-Retention auto-purge terjadwal',
                    'Ekspor laporan lengkap (.docx)',
                ],
                'allowed_tiers' => 'all',
                'is_featured' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'editorial-board',
                'name' => 'Dewan Editorial / LPPM',
                'description' => 'Dirancang untuk pengelola jurnal OJS dalam melakukan desk evaluation dan standardisasi laporan.',
                'billing_type' => 'recurring_days',
                'price_idr' => 249000,
                'credits_included' => 50,
                'duration_days' => 30,
                'features_list' => [
                    '50 kuota telaah naskah per 30 hari',
                    'Standardisasi desk evaluation lintas bidang ilmu',
                    'Akses penuh preset SINTA 1-6 dan Scopus Q1-Q4',
                    'Mode penghapusan otomatis naskah rahasia',
                    'Laporan terpisah Author dan Confidential Editor',
                ],
                'allowed_tiers' => 'all',
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(
                ['slug' => $plan['slug']],
                $plan
            );
        }

        $rubrics = [
            [
                'name' => 'SINTA 1-6 (Standar Akreditasi Arjuna)',
                'tier_category' => 'sinta_1_2',
                'discipline' => 'general',
                'is_system_preset' => true,
                'user_id' => null,
                'criteria_schema' => [
                    [
                        'key' => 'novelty',
                        'label' => 'Kebaruan & Orisinalitas',
                        'description' => 'Sejauh mana naskah menawarkan kontribusi baru dibandingkan penelitian terdahulu.',
                        'max_score' => 5,
                        'weight' => 25,
                    ],
                    [
                        'key' => 'methodology',
                        'label' => 'Ketepatan Metodologi',
                        'description' => 'Kejelasan rancangan penelitian, parameter, populasi/sampel, dan teknik analisis.',
                        'max_score' => 5,
                        'weight' => 25,
                    ],
                    [
                        'key' => 'results_discussion',
                        'label' => 'Kedalaman Hasil & Pembahasan',
                        'description' => 'Konsistensi data dengan klaim, interpretasi tabel/gambar, dan perbandingan literatur.',
                        'max_score' => 5,
                        'weight' => 20,
                    ],
                    [
                        'key' => 'citation_currency',
                        'label' => 'Kemutakhiran Sitasi (5 Tahun Terakhir)',
                        'description' => 'Proporsi rujukan primer mutakhir dan kesesuaian antara sitasi dalam teks dan daftar pustaka.',
                        'max_score' => 5,
                        'weight' => 15,
                    ],
                    [
                        'key' => 'editorial_clarity',
                        'label' => 'Kejelasan Bahasa & Tata Tulis',
                        'description' => 'Keterbacaan akademik, alur IMRaD, serta kepatuhan terhadap gaya selingkung jurnal.',
                        'max_score' => 5,
                        'weight' => 15,
                    ],
                ],
            ],
            [
                'name' => 'Scopus Q1-Q2 (Standar IEEE / Elsevier)',
                'tier_category' => 'scopus_q1_q2',
                'discipline' => 'general',
                'is_system_preset' => true,
                'user_id' => null,
                'criteria_schema' => [
                    [
                        'key' => 'scientific_contribution',
                        'label' => 'Methodological Novelty & Theoretical Contribution',
                        'description' => 'Distinct conceptual or methodological advance beyond incremental dataset or location substitution.',
                        'max_score' => 5,
                        'weight' => 30,
                    ],
                    [
                        'key' => 'experimental_rigor',
                        'label' => 'Experimental Rigor & Reproducibility',
                        'description' => 'Complete hyperparameters, leakage prevention, ablation study, statistical significance, and fair baselines.',
                        'max_score' => 5,
                        'weight' => 25,
                    ],
                    [
                        'key' => 'claim_evidence_alignment',
                        'label' => 'Claim-to-Evidence Integrity',
                        'description' => 'Every claim in Abstract and Conclusion is strictly substantiated by reported quantitative or qualitative evidence.',
                        'max_score' => 5,
                        'weight' => 20,
                    ],
                    [
                        'key' => 'sota_positioning',
                        'label' => 'State-of-the-Art Positioning & References',
                        'description' => 'Accurate benchmarking against recent peer-reviewed literature without citation stuffing.',
                        'max_score' => 5,
                        'weight' => 15,
                    ],
                    [
                        'key' => 'presentation',
                        'label' => 'Academic Clarity & Structure',
                        'description' => 'Concise exposition, clear figures/tables, and adherence to publication ethics standards.',
                        'max_score' => 5,
                        'weight' => 10,
                    ],
                ],
            ],
            [
                'name' => 'Scopus Q3-Q4 (Applied & Multidisciplinary)',
                'tier_category' => 'scopus_q3_q4',
                'discipline' => 'general',
                'is_system_preset' => true,
                'user_id' => null,
                'criteria_schema' => [
                    [
                        'key' => 'practical_relevance',
                        'label' => 'Applied Relevance & Scope Fit',
                        'description' => 'Clear problem statement with measurable implications for practitioners or target community.',
                        'max_score' => 5,
                        'weight' => 25,
                    ],
                    [
                        'key' => 'method_validity',
                        'label' => 'Methodological Validity',
                        'description' => 'Sound data collection, reproducible steps, and appropriate evaluation metrics.',
                        'max_score' => 5,
                        'weight' => 25,
                    ],
                    [
                        'key' => 'evidence_discussion',
                        'label' => 'Analysis & Interpretation',
                        'description' => 'Findings directly address research questions and note limitations transparently.',
                        'max_score' => 5,
                        'weight' => 20,
                    ],
                    [
                        'key' => 'reference_quality',
                        'label' => 'Reference Recency & Balance',
                        'description' => 'Adequate ratio of recent scholarly references supporting background and discussion.',
                        'max_score' => 5,
                        'weight' => 15,
                    ],
                    [
                        'key' => 'language_quality',
                        'label' => 'Language & Formatting',
                        'description' => 'Readable academic English or Indonesian with consistent citation formatting.',
                        'max_score' => 5,
                        'weight' => 15,
                    ],
                ],
            ],
        ];

        foreach ($rubrics as $rubric) {
            JournalRubric::updateOrCreate(
                [
                    'name' => $rubric['name'],
                    'is_system_preset' => true,
                ],
                $rubric
            );
        }
    }
}
