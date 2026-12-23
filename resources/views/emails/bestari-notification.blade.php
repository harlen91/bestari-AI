@php
    $siteUrl = rtrim((string) config('seo.site_url', config('app.url', 'https://bestariai.edukasikodenusantara.biz.id')), '/');
    $accentHex = match ($accentTone ?? 'gold') {
        'coral' => '#EF6C4A',
        'teal' => '#177873',
        default => '#E6B800',
    };
    $badgeBg = match ($accentTone ?? 'gold') {
        'coral' => '#FFE8E1',
        'teal' => '#E0F2F1',
        default => '#FFE47A',
    };
    $badgeInk = match ($accentTone ?? 'gold') {
        'coral' => '#B33B1F',
        'teal' => '#0F4C3A',
        default => '#2C3E50',
    };
    $preheaderText = (string) ($preheader ?? $subtitle ?? $heading ?? 'Notifikasi resmi dari Bestari.ai');
    $detailsList = is_array($details ?? null) ? $details : [];
    $intro = is_array($introLines ?? null) ? $introLines : [];
    $outro = is_array($outroLines ?? null) ? $outroLines : [];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ $heading ?? 'Bestari.ai' }}</title>
</head>
<body style="margin:0;padding:0;background-color:#F3EFE6;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1A1F24;-webkit-font-smoothing:antialiased;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;">
        {{ $preheaderText }}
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
                                        <span style="display:inline-block;background-color:{{ $badgeBg }};color:{{ $badgeInk }};border-radius:999px;padding:5px 12px;font-size:10px;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;">
                                            {{ $badge ?? 'NOTIFIKASI' }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2">
                                        <h1 style="margin:0;font-size:23px;line-height:1.25;font-weight:800;color:#FFFFFF;">
                                            {{ $heading ?? 'Informasi Akun Bestari.ai' }}
                                        </h1>
                                        @if (filled($subtitle ?? null))
                                            <p style="margin:8px 0 0 0;font-size:14px;line-height:1.5;color:#E6F7F5;">
                                                {{ $subtitle }}
                                            </p>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Body Content --}}
                    <tr>
                        <td style="padding:30px 32px 24px 32px;">
                            <p style="margin:0 0 14px 0;font-size:16px;font-weight:700;color:#1A1F24;">
                                {{ $greeting ?? 'Halo,' }}
                            </p>

                            @foreach ($intro as $line)
                                <p style="margin:0 0 14px 0;font-size:14px;line-height:1.65;color:#374151;">
                                    {{ $line }}
                                </p>
                            @endforeach

                            @if (! empty($detailsList))
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:18px 0 22px 0;background-color:#FAF8F3;border:1px solid #E2DDD2;border-left:4px solid {{ $accentHex }};border-radius:12px;">
                                    @foreach ($detailsList as $label => $value)
                                        <tr>
                                            <td style="padding:10px 14px;font-size:12px;font-weight:700;color:#6B7280;border-bottom:{{ $loop->last ? 'none' : '1px dashed #DDD7CA' }};width:42%;vertical-align:top;">
                                                {{ $label }}
                                            </td>
                                            <td style="padding:10px 14px;font-size:13px;font-weight:700;color:#1A1F24;border-bottom:{{ $loop->last ? 'none' : '1px dashed #DDD7CA' }};vertical-align:top;">
                                                {{ $value }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </table>
                            @endif

                            @if (filled($actionUrl ?? null) && filled($actionText ?? null))
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:24px 0 24px 0;">
                                    <tr>
                                        <td align="center">
                                            <a
                                                href="{{ $actionUrl }}"
                                                target="_blank"
                                                rel="noopener"
                                                style="display:inline-block;background-color:#FFD23F;color:#2C3E50;border:2px solid #E6B800;border-radius:999px;padding:13px 30px;font-size:14px;font-weight:800;text-decoration:none;letter-spacing:0.01em;"
                                            >
                                                {{ $actionText }}
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            @foreach ($outro as $line)
                                <p style="margin:0 0 12px 0;font-size:13px;line-height:1.6;color:#4B5563;">
                                    {{ $line }}
                                </p>
                            @endforeach

                            <p style="margin:18px 0 0 0;font-size:14px;line-height:1.6;color:#1A1F24;">
                                Salam hangat,<br>
                                <strong style="color:#177873;">Tim Bestari.ai</strong>
                            </p>

                            @if (filled($actionUrl ?? null))
                                <div style="margin-top:24px;padding-top:18px;border-top:2px dashed #E2DDD2;">
                                    <p style="margin:0 0 8px 0;font-size:11px;line-height:1.5;color:#6B7280;">
                                        Jika tombol <strong>{{ $actionText ?? 'tindakan' }}</strong> di atas tidak berfungsi, salin dan tempel tautan berikut ke peramban Anda:
                                    </p>
                                    <div style="background-color:#FAF8F3;border:1px solid #E2DDD2;border-radius:10px;padding:10px 12px;word-break:break-all;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:11px;line-height:1.5;color:#177873;">
                                        <a href="{{ $actionUrl }}" style="color:#177873;text-decoration:underline;">{{ $actionUrl }}</a>
                                    </div>
                                </div>
                            @endif
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color:#FAF8F3;border-top:1px solid #E2DDD2;padding:18px 32px;text-align:center;">
                            <p style="margin:0 0 4px 0;font-size:12px;font-weight:700;color:#177873;">
                                Bestari.ai
                            </p>
                            <p style="margin:0 0 6px 0;font-size:11px;line-height:1.5;color:#6B7280;">
                                Platform Co-Pilot Mitra Bestari &amp; Editor OJS untuk Jurnal SINTA &amp; Scopus.
                            </p>
                            <p style="margin:0;font-size:11px;color:#6B7280;">
                                <a href="{{ $siteUrl }}" style="color:#177873;font-weight:600;text-decoration:none;">{{ parse_url($siteUrl, PHP_URL_HOST) ?: $siteUrl }}</a>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
