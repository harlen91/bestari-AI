<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Super Admin | Bestari.ai' }}</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#177873">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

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
<body
    data-theme-scope="admin-flip7"
    class="min-h-screen flex flex-col lg:flex-row"
    x-data="{ sidebarOpen: false }"
    @keydown.escape.window="sidebarOpen = false"
>
    <aside class="lg:w-72 lg:shrink-0 lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto bg-[var(--f7-card)] border-b-2 lg:border-b-0 lg:border-r-2 border-[var(--f7-border)] f7-shadow-card flex flex-col relative z-20">
        <div class="px-5 py-5 flex items-center justify-between border-b-2 border-dashed border-[var(--f7-dashed)]">
            <a href="{{ route('admin.dashboard') }}" class="flex flex-col items-start gap-2" aria-label="Bestari.ai Super Admin">
                <span class="f7-logo-wrap">
                    <span class="f7-logo-plate">
                        <span class="f7-logo-word">BESTARI</span><span class="f7-logo-accent">.AI</span>
                    </span>
                </span>
                <span class="ml-2.5">
                    <span class="f7-ribbon">Super Admin</span>
                </span>
            </a>

            <button
                type="button"
                @click="sidebarOpen = !sidebarOpen"
                :aria-expanded="sidebarOpen.toString()"
                aria-controls="admin-sidebar-nav"
                aria-label="Toggle menu admin"
                class="lg:hidden f7-btn-teal min-h-11 px-4 text-xs"
            >
                Menu
            </button>
        </div>

        <nav
            id="admin-sidebar-nav"
            aria-label="Navigasi Super Admin"
            :class="sidebarOpen ? 'flex' : 'hidden lg:flex'"
            class="flex-1 flex-col p-4 gap-2"
        >
            <a href="{{ route('admin.dashboard') }}" class="f7-bounce flex items-center min-h-11 px-4 rounded-full text-sm {{ request()->routeIs('admin.dashboard') ? 'f7-nav-active' : 'font-semibold text-[var(--f7-muted)] hover:bg-[var(--f7-primary-bg)] hover:text-[var(--f7-teal-ink)]' }}">
                Ringkasan KPI
            </a>
            <a href="{{ route('admin.plans') }}" class="f7-bounce flex items-center min-h-11 px-4 rounded-full text-sm {{ request()->routeIs('admin.plans') ? 'f7-nav-active' : 'font-semibold text-[var(--f7-muted)] hover:bg-[var(--f7-primary-bg)] hover:text-[var(--f7-teal-ink)]' }}">
                Paket Berlangganan
            </a>
            <a href="{{ route('admin.promos') }}" class="f7-bounce flex items-center min-h-11 px-4 rounded-full text-sm {{ request()->routeIs('admin.promos') ? 'f7-nav-active' : 'font-semibold text-[var(--f7-muted)] hover:bg-[var(--f7-primary-bg)] hover:text-[var(--f7-teal-ink)]' }}">
                Kode Promo
            </a>
            <a href="{{ route('admin.offers') }}" class="f7-bounce flex items-center min-h-11 px-4 rounded-full text-sm {{ request()->routeIs('admin.offers') ? 'f7-nav-active' : 'font-semibold text-[var(--f7-muted)] hover:bg-[var(--f7-primary-bg)] hover:text-[var(--f7-teal-ink)]' }}">
                Penawaran Email
            </a>
            <a href="{{ route('admin.users') }}" class="f7-bounce flex items-center min-h-11 px-4 rounded-full text-sm {{ request()->routeIs('admin.users') ? 'f7-nav-active' : 'font-semibold text-[var(--f7-muted)] hover:bg-[var(--f7-primary-bg)] hover:text-[var(--f7-teal-ink)]' }}">
                Pengguna &amp; Kredit
            </a>
            <a href="{{ route('admin.transactions') }}" class="f7-bounce flex items-center min-h-11 px-4 rounded-full text-sm {{ request()->routeIs('admin.transactions') ? 'f7-nav-active' : 'font-semibold text-[var(--f7-muted)] hover:bg-[var(--f7-primary-bg)] hover:text-[var(--f7-teal-ink)]' }}">
                Log Transaksi
            </a>
            <a href="{{ route('admin.rubrics') }}" class="f7-bounce flex items-center min-h-11 px-4 rounded-full text-sm {{ request()->routeIs('admin.rubrics') ? 'f7-nav-active' : 'font-semibold text-[var(--f7-muted)] hover:bg-[var(--f7-primary-bg)] hover:text-[var(--f7-teal-ink)]' }}">
                Preset Rubrik Sistem
            </a>

            <div class="pt-4 mt-auto border-t-2 border-dashed border-[var(--f7-dashed)] space-y-2">
                <a href="{{ route('dashboard') }}" class="f7-btn-teal w-full min-h-11 px-4 text-xs">
                    Buka Workbench
                </a>
                <button
                    type="button"
                    onclick="const isDark = document.documentElement.classList.toggle('dark'); localStorage.setItem('bestari-theme', isDark ? 'dark' : 'light');"
                    aria-label="Ubah tema terang atau gelap"
                    class="f7-bounce w-full flex items-center justify-center min-h-11 px-4 rounded-full bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] text-xs font-bold text-[var(--f7-ink)] hover:border-[var(--f7-teal)]"
                >
                    <span class="dark:hidden">Mode Gelap</span>
                    <span class="hidden dark:inline">Mode Terang</span>
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="f7-bounce w-full flex items-center justify-center min-h-11 px-4 rounded-full bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] text-xs font-bold text-[var(--f7-coral-ink)] hover:border-[var(--f7-coral)]">
                        Keluar
                    </button>
                </form>
            </div>
        </nav>
    </aside>

    <div class="flex-1 min-w-0 flex flex-col">
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>
