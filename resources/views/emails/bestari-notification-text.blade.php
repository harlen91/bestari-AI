{{ $heading ?? 'Bestari.ai' }}
@if (filled($subtitle ?? null))
{{ $subtitle }}
@endif

{{ $greeting ?? 'Halo,' }}

@foreach (($introLines ?? []) as $line)
{{ $line }}

@endforeach
@if (! empty($details ?? []))
---
@foreach ($details as $label => $value)
{{ $label }}: {{ $value }}
@endforeach
---

@endif
@if (filled($actionUrl ?? null) && filled($actionText ?? null))
{{ $actionText }}: {{ $actionUrl }}

@endif
@foreach (($outroLines ?? []) as $line)
{{ $line }}

@endforeach
Salam hangat,
Tim Bestari.ai
{{ config('seo.site_url', config('app.url')) }}
