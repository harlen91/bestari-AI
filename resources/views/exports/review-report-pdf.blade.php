<!DOCTYPE html>
<html lang="{{ $session->output_language === 'en' ? 'en' : 'id' }}">
<head>
    <meta charset="UTF-8">
    <title>Laporan Reviu Forensik - {{ $session->manuscript_code }}</title>
    <style>
        @page {
            margin: 22mm 18mm 20mm 18mm;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9.5pt;
            line-height: 1.5;
            color: #1A1F24;
        }
        .header {
            border-bottom: 3px solid #177873;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .brand {
            font-size: 9pt;
            font-weight: bold;
            color: #177873;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin: 0 0 4px 0;
        }
        h1 {
            font-size: 16pt;
            margin: 0 0 4px 0;
            color: #177873;
        }
        .subtitle {
            font-size: 8.5pt;
            color: #4B5563;
            margin: 0;
        }
        h2 {
            font-size: 11.5pt;
            color: #177873;
            border-bottom: 1px solid #D6D3CD;
            padding-bottom: 3px;
            margin: 18px 0 8px 0;
        }
        h2.confidential {
            color: #B45309;
            border-bottom-color: #E6B800;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        th, td {
            border: 1px solid #D6D3CD;
            padding: 6px 8px;
            vertical-align: top;
            text-align: left;
            font-size: 8.5pt;
        }
        .meta-table th {
            width: 32%;
            background: #F4F1EA;
            color: #1A1F24;
            font-weight: bold;
        }
        .rubric-table th {
            background: #177873;
            color: #FFFFFF;
            font-weight: bold;
        }
        .text-center {
            text-align: center;
        }
        .score-cell {
            font-weight: bold;
            color: #177873;
            text-align: center;
            white-space: nowrap;
        }
        .markdown-body h1, .markdown-body h2, .markdown-body h3 {
            color: #1A1F24;
            border: none;
            margin: 10px 0 4px 0;
        }
        .markdown-body h1 { font-size: 11pt; }
        .markdown-body h2 { font-size: 10pt; color: #177873; }
        .markdown-body h3 { font-size: 9.5pt; }
        .markdown-body p { margin: 0 0 6px 0; }
        .markdown-body ul, .markdown-body ol { margin: 0 0 8px 18px; padding: 0; }
        .markdown-body li { margin-bottom: 3px; }
        .finding-box {
            border: 1px solid #D6D3CD;
            border-left: 3px solid #177873;
            background: #FAF8F3;
            padding: 8px 10px;
            margin-bottom: 8px;
            page-break-inside: avoid;
        }
        .finding-box.critical { border-left-color: #C2410C; }
        .finding-box.major { border-left-color: #D97706; }
        .finding-meta {
            font-size: 8pt;
            font-weight: bold;
            color: #1A1F24;
            margin-bottom: 4px;
        }
        .badge {
            display: inline-block;
            padding: 1px 6px;
            font-size: 7.5pt;
            font-weight: bold;
            background: #E5E7EB;
            color: #1A1F24;
            margin-right: 4px;
        }
        .badge-det { background: #E0F2F1; color: #0F4C3A; }
        .badge-res { background: #DCFCE7; color: #166534; }
        .badge-par { background: #FEF3C7; color: #92400E; }
        .badge-unr { background: #FEE2E2; color: #991B1B; }
        .quote {
            font-style: italic;
            color: #374151;
            font-size: 8.5pt;
            margin: 3px 0 4px 0;
        }
        .confidential-banner {
            background: #FFFBEB;
            border: 1px solid #F59E0B;
            padding: 7px 10px;
            font-size: 8.5pt;
            font-weight: bold;
            color: #92400E;
            margin-bottom: 12px;
        }
        .page-break {
            page-break-before: always;
        }
        .footer-note {
            margin-top: 20px;
            border-top: 1px dashed #D6D3CD;
            padding-top: 6px;
            font-size: 7.5pt;
            color: #6B7280;
        }
    </style>
</head>
<body>
    <div class="header">
        <p class="brand">Bestari.ai Forensic Peer-Review Report</p>
        <h1>Laporan Reviu Forensik: {{ $session->manuscript_code }}</h1>
        <p class="subtitle">Dokumen evaluasi mitra bestari terstruktur untuk pengunggahan ke Open Journal Systems (OJS).</p>
    </div>

    <table class="meta-table">
        <tr>
            <th>Kode Naskah</th>
            <td><strong>{{ $session->manuscript_code }}</strong></td>
        </tr>
        <tr>
            <th>Putaran Reviu</th>
            <td>Putaran {{ $session->round_number }}{{ $session->parentSession ? ' (Revisi dari '.$session->parentSession->manuscript_code.')' : '' }}</td>
        </tr>
        <tr>
            <th>Target Jurnal / Tier</th>
            <td>{{ $session->tierLabel() }}</td>
        </tr>
        <tr>
            <th>Disiplin Ilmu</th>
            <td>{{ $session->discipline }}</td>
        </tr>
        <tr>
            <th>Rubrik Evaluasi</th>
            <td>{{ $session->journalRubric?->name ?? 'Rubrik Standar Bestari' }}</td>
        </tr>
        <tr>
            <th>Rekomendasi Final</th>
            <td><strong>{{ $session->recommendationLabel() }}</strong></td>
        </tr>
        <tr>
            <th>Bahasa Laporan</th>
            <td>{{ $session->output_language === 'en' ? 'English' : 'Bahasa Indonesia' }}</td>
        </tr>
        @if (filled($session->user?->institution))
        <tr>
            <th>Institusi Reviewer</th>
            <td>{{ $session->user->institution }}</td>
        </tr>
        @endif
        <tr>
            <th>Tanggal Ekspor</th>
            <td>{{ now()->format('d/m/Y H:i') }} WIB</td>
        </tr>
        <tr>
            <th>Status Zero-Retention</th>
            <td>{{ $session->isPurged() ? 'Naskah telah di-purge' : 'Tersimpan sementara' }}</td>
        </tr>
    </table>

    <h2>1. Penilaian Rubrik OJS</h2>
    @if (! empty($scores))
        <table class="rubric-table">
            <thead>
                <tr>
                    <th style="width: 30%;">Kriteria</th>
                    <th style="width: 14%;" class="text-center">Skor</th>
                    <th style="width: 56%;">Justifikasi Reviewer</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($scores as $row)
                    <tr>
                        <td>
                            <strong>{{ $row['label'] ?? '-' }}</strong>
                            @if (! empty($row['weight']))
                                <br><span style="color:#6B7280;font-size:7.5pt;">Bobot: {{ $row['weight'] }}%</span>
                            @endif
                        </td>
                        <td class="score-cell">{{ $row['score'] ?? '-' }} / {{ $row['max_score'] ?? 5 }}</td>
                        <td>{{ $row['justification'] ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p style="color:#6B7280;font-style:italic;">Belum ada skor rubrik yang tersimpan.</p>
    @endif

    <h2>2. Comments to Author</h2>
    <div class="markdown-body">
        @if (trim($commentsHtml) !== '')
            {!! $commentsHtml !!}
        @else
            <p style="color:#6B7280;font-style:italic;">Belum ada isi laporan pada bagian ini.</p>
        @endif
    </div>

    @if ($includedFindings->isNotEmpty())
        <h2>Lampiran Temuan Terpilih (Verbatim-Anchored)</h2>
        @foreach ($includedFindings as $index => $finding)
            <div class="finding-box {{ in_array($finding->severity, ['critical', 'major'], true) ? $finding->severity : '' }}">
                <div class="finding-meta">
                    {{ $index + 1 }}. [{{ $finding->severityLabel() }} | {{ $finding->pillarLabel() }} | {{ $finding->section_reference }}]
                    @if ($finding->is_deterministic)
                        <span class="badge badge-det">Deterministik</span>
                    @endif
                    @if ($finding->resolutionLabel())
                        @php
                            $resClass = match ($finding->resolution_status) {
                                'resolved' => 'badge-res',
                                'partial' => 'badge-par',
                                default => 'badge-unr',
                            };
                        @endphp
                        <span class="badge {{ $resClass }}">{{ $finding->resolutionLabel() }}</span>
                    @endif
                </div>
                @if (filled($finding->verbatim_quote))
                    <p class="quote">"{{ $finding->verbatim_quote }}"</p>
                @endif
                <p style="margin:0;">{{ $finding->suggested_comment ?: $finding->forensic_analysis }}</p>
            </div>
        @endforeach
    @endif

    <div class="page-break"></div>
    <h2 class="confidential">3. Confidential Comments to Editor</h2>
    <div class="confidential-banner">
        RAHASIA: Bagian ini hanya untuk Editor Jurnal dan tidak dibagikan kepada penulis.
    </div>
    <div class="markdown-body">
        @if (trim($confidentialHtml) !== '')
            {!! $confidentialHtml !!}
        @else
            <p style="color:#6B7280;font-style:italic;">Belum ada catatan rahasia untuk editor.</p>
        @endif
    </div>

    <div class="footer-note">
        Diekspor secara otomatis dari Bestari.ai pada {{ now()->format('d/m/Y H:i') }}. Keputusan editorial akhir tetap sepenuhnya menjadi wewenang Dewan Editor dan Mitra Bestari.
    </div>
</body>
</html>
