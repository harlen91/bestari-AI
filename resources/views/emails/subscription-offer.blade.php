@php
    $siteUrl = rtrim((string) config('seo.site_url', config('app.url', 'https://bestariai.edukasikodenusantara.biz.id')), '/');
    $paragraphs = array_values(array_filter(array_map('trim', preg_split("/\r\n|\r|\n/", (string) ($introMessage ?? '')) ?: [])));
    $plansData = is_array($plans ?? null) ? $plans : [];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ $headline ?? 'Penawaran Paket Bestari.ai' }}</title>
</head>
<body style="margin:0;padding:0;background-color:#F3EFE6;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1A1F24;-webkit-font-smoothing:antialiased;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;">
        {{ $preheader ?? $headline ?? 'Penawaran spesial paket berlangganan Bestari.ai.' }}
    </div>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#F3EFE6;padding:28px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:600px;background-color:#FFFFFF;border:2px solid #D7D2C5;border-radius:20px;overflow:hidden;box-shadow:0 8px 24px rgba(23,120,115,0.08);">
                    {{-- Teal Gradient Header --}}
                    <tr>
                        <td style="background-color:#177873;background-image:linear-gradient(135deg,#177873 0%,#1E8C86 60%,#2BA8A2 100%);padding:28px 32px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                                <tr>
                                    <td align="left" style="padding-bottom:16px;">
                                        <span style="display:inline-block;background-color:#FFFFFF;border:2px solid #FFD23F;border-radius:10px;padding:5px 12px;font-size:15px;font-weight:800;letter-spacing:0.06em;color:#177873;">
                                            BESTARI<span style="color:#E6B800;">.AI</span>
                                        </span>
                                    </td>
                                    <td align="right" style="padding-bottom:16px;">
                                        <span style="display:inline-block;background-color:#FFE47A;color:#2C3E50;border-radius:999px;padding:5px 12px;font-size:10px;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;">
                                            {{ ! empty($isTest) ? 'UJI COBA ADMIN' : 'PENAWARAN PAKET' }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2">
                                        <h1 style="margin:0;font-size:23px;line-height:1.25;font-weight:800;color:#FFFFFF;">
                                            {{ $headline ?? 'Tingkatkan Kecepatan & Akurasi Telaah Naskah Anda' }}
                                        </h1>
                                        <p style="margin:8px 0 0 0;font-size:13px;line-height:1.5;color:#E6F7F5;">
                                            Pilih paket kuota SINTA &amp; Scopus sesuai kebutuhan publikasi Anda.
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:28px 32px 24px 32px;">
                            <p style="margin:0 0 14px 0;font-size:16px;font-weight:700;color:#1A1F24;">
                                Halo {{ $recipientName ?? 'Mitra Bestari' }},
                            </p>

                            @foreach ($paragraphs as $p)
                                <p style="margin:0 0 14px 0;font-size:14px;line-height:1.65;color:#374151;">
                                    {{ $p }}
                                </p>
                            @endforeach

                            @if (! empty($promo))
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:18px 0 22px 0;background-color:#FFFBEB;border:2px dashed #E6B800;border-radius:14px;">
                                    <tr>
                                        <td style="padding:14px 18px;text-align:center;">
                                            <p style="margin:0 0 4px 0;font-size:11px;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:#92400E;">
                                                Kode Promo Spesial
                                            </p>
                                            <p style="margin:0 0 4px 0;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:20px;font-weight:800;color:#177873;letter-spacing:0.08em;">
                                                {{ $promo['code'] }}
                                            </p>
                                            <p style="margin:0;font-size:12px;font-weight:700;color:#374151;">
                                                {{ $promo['type_label'] }}: {{ $promo['value_label'] }}
                                                @if (! empty($promo['expires_label']))
                                                    | Berlaku hingga {{ $promo['expires_label'] }}
                                                @endif
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            @foreach ($plansData as $plan)
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 16px 0;background-color:#FAF8F3;border:2px solid {{ ! empty($plan['is_featured']) ? '#E6B800' : '#D7D2C5' }};border-left:5px solid {{ ! empty($plan['is_featured']) ? '#E6B800' : '#177873' }};border-radius:14px;">
                                    <tr>
                                        <td style="padding:16px 18px;">
                                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                                                <tr>
                                                    <td align="left" valign="top">
                                                        <p style="margin:0;font-size:16px;font-weight:800;color:#1A1F24;">
                                                            {{ $plan['name'] }}
                                                        </p>
                                                        <p style="margin:2px 0 0 0;font-size:12px;font-weight:700;color:#177873;">
                                                            {{ $plan['credits_label'] }} | {{ $plan['duration_label'] }}
                                                        </p>
                                                    </td>
                                                    <td align="right" valign="top" style="white-space:nowrap;">
                                                        @if (! empty($plan['has_discount']))
                                                            <p style="margin:0;font-size:11px;color:#6B7280;text-decoration:line-through;">
                                                                {{ $plan['original_price'] }}
                                                            </p>
                                                            <p style="margin:0;font-size:18px;font-weight:800;color:#177873;">
                                                                {{ $plan['final_price'] }}
                                                            </p>
                                                        @else
                                                            <p style="margin:0;font-size:18px;font-weight:800;color:#1A1F24;">
                                                                {{ $plan['original_price'] }}
                                                            </p>
                                                        @endif
                                                    </td>
                                                </tr>
                                            </table>

                                            @if (! empty($plan['features']))
                                                <ul style="margin:10px 0 0 0;padding-left:18px;font-size:12.5px;line-height:1.55;color:#4B5563;">
                                                    @foreach ($plan['features'] as $feat)
                                                        <li style="margin-bottom:3px;">{{ $feat }}</li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            @endforeach

                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:22px 0 22px 0;">
                                <tr>
                                    <td align="center">
                                        <a
                                            href="{{ $ctaUrl }}"
                                            target="_blank"
                                            rel="noopener"
                                            style="display:inline-block;background-color:#FFD23F;color:#2C3E50;border:2px solid #E6B800;border-radius:999px;padding:13px 32px;font-size:14px;font-weight:800;text-decoration:none;letter-spacing:0.01em;"
                                        >
                                            Pilih Paket Sekarang
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 12px 0;font-size:13px;line-height:1.6;color:#4B5563;">
                                Pembayaran dapat dilakukan melalui QRIS, Virtual Account, atau e-wallet via Midtrans, dan dilengkapi kwitansi PDF resmi bernomor untuk keperluan reimbursement LPPM.
                            </p>

                            <p style="margin:16px 0 0 0;font-size:14px;line-height:1.6;color:#1A1F24;">
                                Salam hangat,<br>
                                <strong style="color:#177873;">Tim Bestari.ai</strong>
                            </p>

                            <div style="margin-top:22px;padding-top:16px;border-top:2px dashed #E2DDD2;">
                                <p style="margin:0 0 6px 0;font-size:11px;line-height:1.5;color:#6B7280;">
                                    Jika tombol di atas tidak berfungsi, salin tautan berikut ke peramban Anda:
                                </p>
                                <div style="background-color:#FAF8F3;border:1px solid #E2DDD2;border-radius:10px;padding:9px 12px;word-break:break-all;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:11px;color:#177873;">
                                    <a href="{{ $ctaUrl }}" style="color:#177873;text-decoration:underline;">{{ $ctaUrl }}</a>
                                </div>
                            </div>
                        </td>
                    </tr>

                    {{-- Footer with Unsubscribe --}}
                    <tr>
                        <td style="background-color:#FAF8F3;border-top:1px solid #E2DDD2;padding:18px 32px;text-align:center;">
                            <p style="margin:0 0 4px 0;font-size:12px;font-weight:700;color:#177873;">
                                Bestari.ai
                            </p>
                            <p style="margin:0 0 8px 0;font-size:11px;line-height:1.5;color:#6B7280;">
                                Platform Co-Pilot Mitra Bestari &amp; Editor OJS untuk Jurnal SINTA &amp; Scopus.
                            </p>
                            <p style="margin:0;font-size:11px;line-height:1.5;color:#6B7280;">
                                <a href="{{ $siteUrl }}" style="color:#177873;font-weight:600;text-decoration:none;">{{ parse_url($siteUrl, PHP_URL_HOST) ?: $siteUrl }}</a>
                                @if (! empty($unsubscribeUrl))
                                    &nbsp;|&nbsp;
                                    <a href="{{ $unsubscribeUrl }}" style="color:#6B7280;text-decoration:underline;">Berhenti menerima email penawaran</a>
                                @endif
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
