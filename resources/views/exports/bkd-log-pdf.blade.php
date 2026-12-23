<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Kinerja Mitra Bestari (BKD/LKD)</title>
    <style>
        @page {
            margin: 18mm 16mm 18mm 16mm;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9pt;
            line-height: 1.45;
            color: #1A1F24;
        }
        .header {
            border-bottom: 3px solid #177873;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .brand {
            font-size: 8.5pt;
            font-weight: bold;
            color: #177873;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin: 0 0 3px 0;
        }
        h1 {
            font-size: 14.5pt;
            margin: 0 0 3px 0;
            color: #177873;
        }
        .subtitle {
            font-size: 8.5pt;
            color: #4B5563;
            margin: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        th, td {
            border: 1px solid #D6D3CD;
            padding: 5px 7px;
            vertical-align: top;
            font-size: 8pt;
            text-align: left;
        }
        .info-table th {
            width: 24%;
            background: #F4F1EA;
            font-weight: bold;
        }
        .summary-table td {
            width: 25%;
            background: #FAF8F3;
            text-align: center;
            padding: 8px;
        }
        .summary-num {
            font-size: 14pt;
            font-weight: bold;
            color: #177873;
            display: block;
        }
        .summary-label {
            font-size: 7.5pt;
            color: #4B5563;
        }
        .log-table th {
            background: #177873;
            color: #FFFFFF;
            font-weight: bold;
        }
        .text-center { text-align: center; }
        .signature-table {
            margin-top: 26px;
            border: none;
        }
        .signature-table td {
            border: none;
            width: 50%;
            padding: 4px 10px;
            font-size: 8.5pt;
        }
        .sig-space {
            height: 48px;
        }
        .footer-note {
            margin-top: 16px;
            border-top: 1px dashed #D6D3CD;
            padding-top: 5px;
            font-size: 7.5pt;
            color: #6B7280;
        }
    </style>
</head>
<body>
    <div class="header">
        <p class="brand">Bestari.ai | Rekap Kinerja BKD / LKD</p>
        <h1>Log Bukti Kegiatan Mitra Bestari</h1>
        <p class="subtitle">Rekapitulasi sesi telaah naskah ilmiah selesai untuk pelaporan Beban Kerja Dosen (BKD) / LKD.</p>
    </div>

    <table class="info-table">
        <tr>
            <th>Nama Reviewer</th>
            <td><strong>{{ $user->name }}</strong></td>
            <th>Periode</th>
            <td>{{ $periodLabel }}</td>
        </tr>
        <tr>
            <th>Email</th>
            <td>{{ $user->email }}</td>
            <th>Institusi</th>
            <td>{{ $user->institution ?: '-' }}</td>
        </tr>
    </table>

    <table class="summary-table">
        <tr>
            <td>
                <span class="summary-num">{{ $sessions->count() }}</span>
                <span class="summary-label">Total Telaah Selesai</span>
            </td>
            <td>
                <span class="summary-num">{{ $revisionCount }}</span>
                <span class="summary-label">Telaah Putaran Revisi (R2+)</span>
            </td>
            <td>
                <span class="summary-num">{{ $totalFindings }}</span>
                <span class="summary-label">Total Temuan Terpilih</span>
            </td>
            <td>
                <span class="summary-num">{{ $scopusCount }}</span>
                <span class="summary-label">Naskah Target Scopus</span>
            </td>
        </tr>
    </table>

    @if ($sessions->isEmpty())
        <p style="padding: 16px; border: 1px dashed #D6D3CD; text-align: center; color: #6B7280;">
            Belum ada sesi telaah selesai pada periode yang dipilih.
        </p>
    @else
        <table class="log-table">
            <thead>
                <tr>
                    <th style="width: 5%;" class="text-center">No</th>
                    <th style="width: 14%;">Tanggal</th>
                    <th style="width: 16%;">Kode Naskah</th>
                    <th style="width: 9%;" class="text-center">Putaran</th>
                    <th style="width: 14%;">Target Tier</th>
                    <th style="width: 19%;">Disiplin / Rubrik</th>
                    <th style="width: 13%;">Rekomendasi</th>
                    <th style="width: 10%;" class="text-center">Temuan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sessions as $idx => $item)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $item->created_at->format('d/m/Y') }}</td>
                        <td><strong>{{ $item->manuscript_code }}</strong></td>
                        <td class="text-center">R{{ $item->round_number }}</td>
                        <td>{{ $item->tierLabel() }}</td>
                        <td>
                            {{ $item->discipline }}
                            <br><span style="color:#6B7280;font-size:7pt;">{{ $item->journalRubric?->name ?? 'Standar' }}</span>
                        </td>
                        <td>{{ $item->recommendationLabel() }}</td>
                        <td class="text-center">{{ $item->included_findings_count }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="signature-table">
        <tr>
            <td></td>
            <td>
                {{ $user->institution ? $user->institution.', ' : '' }}{{ now()->format('d F Y') }}<br>
                Reviewer / Mitra Bestari,
                <div class="sig-space"></div>
                <strong>{{ $user->name }}</strong><br>
                {{ $user->email }}
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen ini dihasilkan oleh Bestari.ai pada {{ now()->format('d/m/Y H:i') }} WIB berdasarkan catatan sesi telaah terverifikasi di akun reviewer.
    </div>
</body>
</html>
