<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi Pembayaran - {{ $transaction->invoice_number }}</title>
    <style>
        @page {
            margin: 18mm 18mm 18mm 18mm;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9.5pt;
            line-height: 1.5;
            color: #1A1F24;
        }
        .top-bar {
            border-bottom: 3px solid #177873;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .top-table {
            width: 100%;
            border-collapse: collapse;
        }
        .top-table td {
            vertical-align: top;
            border: none;
            padding: 0;
        }
        .brand {
            font-size: 16pt;
            font-weight: bold;
            color: #177873;
            margin: 0 0 2px 0;
        }
        .brand-sub {
            font-size: 8.5pt;
            color: #4B5563;
            margin: 0;
        }
        .doc-title {
            font-size: 13pt;
            font-weight: bold;
            color: #1A1F24;
            text-align: right;
            margin: 0 0 4px 0;
        }
        .paid-badge {
            display: inline-block;
            background: #DCFCE7;
            color: #166534;
            border: 1px solid #16A34A;
            font-size: 8.5pt;
            font-weight: bold;
            padding: 2px 10px;
            letter-spacing: 0.08em;
        }
        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .meta-grid th, .meta-grid td {
            border: 1px solid #D6D3CD;
            padding: 6px 9px;
            font-size: 8.5pt;
            text-align: left;
        }
        .meta-grid th {
            background: #F4F1EA;
            width: 22%;
            font-weight: bold;
            color: #1A1F24;
        }
        .parties-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .parties-table td {
            width: 50%;
            vertical-align: top;
            border: 1px solid #D6D3CD;
            padding: 10px 12px;
            background: #FAF8F3;
            font-size: 8.5pt;
        }
        .party-label {
            font-size: 7.5pt;
            font-weight: bold;
            color: #177873;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin: 0 0 4px 0;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .items-table th {
            background: #177873;
            color: #FFFFFF;
            font-size: 8.5pt;
            font-weight: bold;
            padding: 7px 10px;
            border: 1px solid #177873;
            text-align: left;
        }
        .items-table td {
            border: 1px solid #D6D3CD;
            padding: 9px 10px;
            font-size: 9pt;
            vertical-align: top;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .totals-table {
            width: 52%;
            margin-left: 48%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .totals-table td {
            border: 1px solid #D6D3CD;
            padding: 6px 10px;
            font-size: 9pt;
        }
        .totals-table .grand-total td {
            background: #F4F1EA;
            font-weight: bold;
            font-size: 10.5pt;
            color: #177873;
            border-top: 2px solid #177873;
        }
        .note-box {
            border: 1px dashed #9CA3AF;
            background: #FAF8F3;
            padding: 10px 12px;
            font-size: 8pt;
            color: #374151;
            margin-top: 12px;
        }
        .footer {
            margin-top: 26px;
            border-top: 1px solid #D6D3CD;
            padding-top: 8px;
            font-size: 7.5pt;
            color: #6B7280;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <table class="top-table">
            <tr>
                <td style="width: 55%;">
                    <p class="brand">BESTARI.AI</p>
                    <p class="brand-sub">Layanan Asisten Telaah Forensik Naskah Ilmiah</p>
                </td>
                <td style="width: 45%; text-align: right;">
                    <p class="doc-title">KWITANSI / INVOICE RESMI</p>
                    <span class="paid-badge">LUNAS</span>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-grid">
        <tr>
            <th>Nomor Invoice</th>
            <td><strong>{{ $transaction->invoice_number }}</strong></td>
            <th>Order ID</th>
            <td>{{ $transaction->order_id }}</td>
        </tr>
        <tr>
            <th>Tanggal Lunas</th>
            <td>{{ ($transaction->paid_at ?? $transaction->created_at)->format('d/m/Y H:i') }} WIB</td>
            <th>Metode Bayar</th>
            <td style="text-transform: uppercase;">{{ $transaction->payment_type ?: 'Midtrans' }}</td>
        </tr>
    </table>

    <table class="parties-table">
        <tr>
            <td>
                <p class="party-label">Ditagihkan Kepada</p>
                <strong>{{ $user?->name ?? '-' }}</strong><br>
                {{ $user?->email ?? '-' }}<br>
                Institusi: {{ $user?->institution ?: '-' }}
            </td>
            <td>
                <p class="party-label">Penerbit Kwitansi</p>
                <strong>Bestari.ai</strong><br>
                Platform Forensic Peer-Review Co-Pilot<br>
                Status Transaksi: Terverifikasi Otomatis
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 54%;">Deskripsi Layanan</th>
                <th style="width: 14%;" class="text-center">Kuantitas</th>
                <th style="width: 32%;" class="text-right">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong>{{ $plan?->name ?? 'Paket Kuota Bestari.ai' }}</strong><br>
                    <span style="font-size:8pt;color:#4B5563;">
                        Termasuk {{ (int) ($plan?->credits_included ?? 0) }} kredit telaah naskah
                        @if ($plan)
                            ({{ $plan->durationLabel() }})
                        @endif
                    </span>
                    @if ($transaction->bonus_credits > 0)
                        <br><span style="font-size:8pt;color:#177873;font-weight:bold;">
                            + {{ $transaction->bonus_credits }} bonus kredit promo{{ $promo ? ' ('.$promo->code.')' : '' }}
                        </span>
                    @endif
                </td>
                <td class="text-center">1</td>
                <td class="text-right">{{ $transaction->formattedOriginalAmount() }}</td>
            </tr>
        </tbody>
    </table>

    <table class="totals-table">
        <tr>
            <td>Harga Paket</td>
            <td class="text-right">{{ $transaction->formattedOriginalAmount() }}</td>
        </tr>
        @if ($transaction->discount_amount > 0)
        <tr>
            <td>Diskon Promo{{ $promo ? ' ('.$promo->code.')' : '' }}</td>
            <td class="text-right" style="color:#B45309;">- {{ $transaction->formattedDiscountAmount() }}</td>
        </tr>
        @endif
        <tr class="grand-total">
            <td>Total Dibayar</td>
            <td class="text-right">{{ $transaction->formattedAmount() }}</td>
        </tr>
    </table>

    <div class="note-box">
        <strong>Catatan untuk Keperluan Reimbursement LPPM / Institusi:</strong><br>
        Kwitansi ini diterbitkan secara elektronik oleh sistem Bestari.ai berdasarkan konfirmasi pembayaran resmi dan dinyatakan sah tanpa tanda tangan basah.
        Nomor referensi pembayaran tercatat sebagai <strong>{{ $transaction->order_id }}</strong> dengan nomor dokumen <strong>{{ $transaction->invoice_number }}</strong>.
    </div>

    <div class="footer">
        Dicetak dari Bestari.ai pada {{ now()->format('d/m/Y H:i') }} WIB.
    </div>
</body>
</html>
