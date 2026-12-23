@php
    $siteUrl = rtrim((string) config('seo.site_url', url('/')), '/');
    $cleanPath = request()->is('/') ? '/' : '/'.ltrim(request()->path(), '/');
    $canonicalUrl = $siteUrl.$cleanPath;
    $metaTitle = (string) ($title ?? config('seo.default_title'));
    $metaDescription = (string) ($description ?? config('seo.default_description'));
    $metaRobots = (string) ($robots ?? 'index, follow, max-image-preview:large, max-snippet:-1');
    $ogImageUrl = $siteUrl.'/'.ltrim((string) config('seo.og_image', '/images/og-bestari.png'), '/');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="keywords" content="{{ config('seo.default_keywords') }}">
    <meta name="robots" content="{{ $metaRobots }}">
    <meta name="theme-color" content="#177873">
    <link rel="canonical" href="{{ $canonicalUrl }}">

    @if (filled(config('seo.google_site_verification')))
        <meta name="google-site-verification" content="{{ config('seo.google_site_verification') }}">
    @endif

    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="manifest" href="/site.webmanifest">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('seo.site_name', 'Bestari.ai') }}">
    <meta property="og:locale" content="{{ config('seo.locale', 'id_ID') }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:image" content="{{ $ogImageUrl }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Bestari.ai: Co-Pilot Mitra Bestari OJS untuk Jurnal SINTA dan Scopus">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $ogImageUrl }}">

    {{ $structuredData ?? '' }}

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,600;0,6..72,700;1,6..72,400&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">

    <script>
        (function () {
            const stored = localStorage.getItem('bestari-theme');
            if (stored === 'dark' || (!stored && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body data-theme-scope="flip7" class="min-h-screen flex flex-col">
    <header class="bg-[var(--f7-card)] border-b-2 border-[var(--f7-border)] f7-shadow-card sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-2 sm:gap-4">
            <a href="{{ url('/') }}" class="flex items-center gap-3 shrink-0" aria-label="Bestari.ai">
                <span class="f7-logo-wrap">
                    <span class="f7-logo-plate">
                        <span class="f7-logo-word text-base sm:text-xl">BESTARI</span><span class="f7-logo-accent text-lg sm:text-[1.35rem]">.AI</span>
                    </span>
                </span>
                <span class="hidden lg:inline text-xs font-extrabold uppercase tracking-wider text-[var(--f7-teal-ink)]">Peer-Review Workbench</span>
            </a>

            <nav aria-label="Navigasi utama" class="flex items-center gap-1.5 sm:gap-2.5">
                @if (request()->is('/'))
                    <a href="#cara-kerja" class="hidden md:inline-flex items-center min-h-10 px-3.5 rounded-full text-xs font-bold text-[var(--f7-muted)] hover:bg-[var(--f7-primary-bg)] hover:text-[var(--f7-teal-ink)] transition-colors whitespace-nowrap">
                        Alur Audit
                    </a>
                    <a href="#fitur" class="hidden md:inline-flex items-center min-h-10 px-3.5 rounded-full text-xs font-bold text-[var(--f7-muted)] hover:bg-[var(--f7-primary-bg)] hover:text-[var(--f7-teal-ink)] transition-colors whitespace-nowrap">
                        Fitur
                    </a>
                    <a href="#paket" class="hidden md:inline-flex items-center min-h-10 px-3.5 rounded-full text-xs font-bold text-[var(--f7-muted)] hover:bg-[var(--f7-primary-bg)] hover:text-[var(--f7-teal-ink)] transition-colors whitespace-nowrap">
                        Paket
                    </a>
                @endif

                <button
                    type="button"
                    onclick="const isDark = document.documentElement.classList.toggle('dark'); localStorage.setItem('bestari-theme', isDark ? 'dark' : 'light');"
                    aria-label="Ubah tema terang atau gelap"
                    class="f7-bounce inline-flex items-center justify-center min-h-11 px-3 rounded-full bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] text-xs font-bold text-[var(--f7-ink)] hover:border-[var(--f7-teal)] whitespace-nowrap"
                >
                    <span class="dark:hidden">Gelap</span>
                    <span class="hidden dark:inline">Terang</span>
                </button>

                @auth
                    <a href="{{ auth()->user()->isSuperAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="f7-btn-gold min-h-11 px-4 text-xs whitespace-nowrap">
                        Buka Panel
                    </a>
                @else
                    <a href="{{ route('login') }}" class="f7-btn-teal min-h-11 px-3 sm:px-4 text-xs whitespace-nowrap">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="f7-btn-gold min-h-11 px-3 sm:px-5 text-xs whitespace-nowrap">
                        <span class="sm:hidden">Daftar</span>
                        <span class="hidden sm:inline">Daftar Reviewer</span>
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="flex-1">
        {{ $slot }}
    </main>

    <footer class="bg-[var(--f7-card)] border-t-2 border-dashed border-[var(--f7-dashed)] mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-sm">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3">
                <span class="font-extrabold text-[var(--f7-teal-ink)] tracking-wide">Bestari.ai</span>
                <span class="text-[var(--f7-muted)] font-medium">Workbench telaah naskah ilmiah berbasis bukti kutipan langsung.</span>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ url('/#cara-kerja') }}" class="text-xs font-bold text-[var(--f7-muted)] hover:text-[var(--f7-teal-ink)] px-2">Alur Audit</a>
                <a href="{{ url('/#fitur') }}" class="text-xs font-bold text-[var(--f7-muted)] hover:text-[var(--f7-teal-ink)] px-2">Fitur</a>
                <a href="{{ url('/#paket') }}" class="text-xs font-bold text-[var(--f7-muted)] hover:text-[var(--f7-teal-ink)] px-2">Paket</a>
                <a href="{{ route('login') }}" class="f7-btn-teal min-h-10 px-4 text-xs">Masuk</a>
                <a href="{{ route('register') }}" class="f7-btn-gold min-h-10 px-4 text-xs">Registrasi</a>
            </div>
        </div>
    </footer>

    @livewireScripts
    @stack('scripts')
</body>
</html>
