<?php

return [
    'site_url' => rtrim((string) env('APP_URL', 'https://bestariai.edukasikodenusantara.biz.id'), '/'),
    'site_name' => 'Bestari.ai',
    'default_title' => 'Bestari.ai: Co-Pilot Mitra Bestari OJS untuk Jurnal SINTA & Scopus',
    'default_description' => 'Asisten telaah forensik naskah ilmiah berbasis kutipan langsung untuk mitra bestari dan editor jurnal OJS (SINTA 1-6 & Scopus Q1-Q4). Audit klaim-bukti, metodologi, sitasi 2022-2026, Batch Desk-Eval, serta ekspor DOCX/PDF & rekap BKD.',
    'default_keywords' => 'mitra bestari OJS, peer review AI Indonesia, audit naskah SINTA, telaah artikel Scopus, desk evaluation OJS, rekap BKD mitra bestari, review jurnal ilmiah, Bestari.ai',
    'locale' => 'id_ID',
    'og_image' => '/images/og-bestari.png',
    'google_site_verification' => (string) env('GOOGLE_SITE_VERIFICATION', ''),
];
