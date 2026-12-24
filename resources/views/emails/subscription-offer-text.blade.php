{{ $headline ?? 'Penawaran Paket Bestari.ai' }}

Halo {{ $recipientName ?? 'Mitra Bestari' }},

{{ $introMessage ?? '' }}

@if (! empty($promo))
---
KODE PROMO: {{ $promo['code'] }} ({{ $promo['type_label'] }}: {{ $promo['value_label'] }})
@if (! empty($promo['expires_label']))
Berlaku hingga: {{ $promo['expires_label'] }}
@endif
---

@endif
@foreach (($plans ?? []) as $plan)
* {{ $plan['name'] }} ({{ $plan['credits_label'] }} | {{ $plan['duration_label'] }})
  Harga: {{ ! empty($plan['has_discount']) ? $plan['final_price'].' (dari '.$plan['original_price'].')' : $plan['original_price'] }}
@endforeach

Pilih Paket Sekarang: {{ $ctaUrl }}

Salam hangat,
Tim Bestari.ai
{{ config('seo.site_url', config('app.url')) }}
@if (! empty($unsubscribeUrl))

Berhenti menerima email penawaran: {{ $unsubscribeUrl }}
@endif
