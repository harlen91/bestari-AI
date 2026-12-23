<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Workbench | Bestari.ai' }}</title>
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
    data-theme-scope="flip7"
    class="min-h-screen flex flex-col lg:flex-row"
    x-data="{ sidebarOpen: false }"
    @keydown.escape.window="sidebarOpen = false"
>
    <aside class="lg:w-64 lg:shrink-0 lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto bg-[var(--f7-card)] border-b-2 lg:border-b-0 lg:border-r-2 border-[var(--f7-border)] f7-shadow-card flex flex-col relative z-20">
        <div class="px-5 py-5 flex items-center justify-between border-b-2 border-dashed border-[var(--f7-dashed)]">
            <a href="{{ route('dashboard') }}" class="flex flex-col items-start gap-2" aria-label="Bestari.ai Mitra Bestari">
                <span class="f7-logo-wrap">
                    <span class="f7-logo-plate">
                        <span class="f7-logo-word">BESTARI</span><span class="f7-logo-accent">.AI</span>
                    </span>
                </span>
                <span class="ml-2.5">
                    <span class="f7-ribbon">Mitra Bestari</span>
                </span>
            </a>

            <button
                type="button"
                @click="sidebarOpen = !sidebarOpen"
                :aria-expanded="sidebarOpen.toString()"
                aria-controls="subscriber-sidebar-nav"
                aria-label="Toggle menu navigasi"
                class="lg:hidden f7-btn-teal min-h-11 px-4 text-xs"
            >
                Menu
            </button>
        </div>

        <nav
            id="subscriber-sidebar-nav"
            aria-label="Navigasi workspace"
            :class="sidebarOpen ? 'flex' : 'hidden lg:flex'"
            class="flex-1 flex-col p-4 gap-2"
        >
            <a href="{{ route('billing') }}" class="f7-bounce rounded-2xl bg-[var(--f7-cream)] border-2 border-[var(--f7-border)] px-4 py-3 flex items-center justify-between gap-2 mb-1 hover:border-[var(--f7-gold)]" title="Sisa kredit telaah">
                <span class="text-xs font-extrabold uppercase tracking-wider text-[var(--f7-muted)]">Kredit Telaah</span>
                <span class="font-mono text-lg font-extrabold {{ auth()->user()->review_credits <= 1 ? 'text-[var(--f7-coral-ink)]' : 'text-[var(--f7-teal-ink)]' }}">
                    {{ auth()->user()->review_credits }}
                </span>
            </a>

            <a href="{{ route('dashboard') }}" class="f7-bounce flex items-center min-h-11 px-4 rounded-full text-sm {{ request()->routeIs('dashboard') ? 'f7-nav-active' : 'font-semibold text-[var(--f7-muted)] hover:bg-[var(--f7-primary-bg)] hover:text-[var(--f7-teal-ink)]' }}">
                Riwayat Telaah
            </a>
            <a href="{{ route('reviews.create') }}" class="f7-bounce flex items-center min-h-11 px-4 rounded-full text-sm {{ request()->routeIs('reviews.create') ? 'f7-nav-active' : 'font-semibold text-[var(--f7-muted)] hover:bg-[var(--f7-primary-bg)] hover:text-[var(--f7-teal-ink)]' }}">
                Naskah Baru
            </a>
            <a href="{{ route('reviews.batch') }}" class="f7-bounce flex items-center min-h-11 px-4 rounded-full text-sm {{ request()->routeIs('reviews.batch*') ? 'f7-nav-active' : 'font-semibold text-[var(--f7-muted)] hover:bg-[var(--f7-primary-bg)] hover:text-[var(--f7-teal-ink)]' }}">
                Batch Desk-Eval
            </a>
            <a href="{{ route('rubrics.index') }}" class="f7-bounce flex items-center min-h-11 px-4 rounded-full text-sm {{ request()->routeIs('rubrics.*') ? 'f7-nav-active' : 'font-semibold text-[var(--f7-muted)] hover:bg-[var(--f7-primary-bg)] hover:text-[var(--f7-teal-ink)]' }}">
                Rubrik OJS
            </a>
            <a href="{{ route('team.workspace') }}" class="f7-bounce flex items-center min-h-11 px-4 rounded-full text-sm {{ request()->routeIs('team.*') ? 'f7-nav-active' : 'font-semibold text-[var(--f7-muted)] hover:bg-[var(--f7-primary-bg)] hover:text-[var(--f7-teal-ink)]' }}">
                Tim Editorial
            </a>
            <a href="{{ route('billing') }}" class="f7-bounce flex items-center min-h-11 px-4 rounded-full text-sm {{ request()->routeIs('billing') ? 'f7-nav-active' : 'font-semibold text-[var(--f7-muted)] hover:bg-[var(--f7-primary-bg)] hover:text-[var(--f7-teal-ink)]' }}">
                Billing &amp; Kuota
            </a>
            <a href="{{ route('profile.settings') }}" class="f7-bounce flex items-center min-h-11 px-4 rounded-full text-sm {{ request()->routeIs('profile.settings') ? 'f7-nav-active' : 'font-semibold text-[var(--f7-muted)] hover:bg-[var(--f7-primary-bg)] hover:text-[var(--f7-teal-ink)]' }}">
                Pengaturan Profil
            </a>
            @if (auth()->user()->isSuperAdmin())
                <a href="{{ route('admin.dashboard') }}" class="f7-btn-teal w-full min-h-11 px-4 text-xs mt-1">
                    Panel Admin
                </a>
            @endif

            <div class="pt-4 mt-auto border-t-2 border-dashed border-[var(--f7-dashed)] space-y-2">
                <div class="flex items-center gap-2.5 px-2 py-1.5 min-w-0">
                    <span
                        class="w-8 h-8 rounded-full text-white text-xs font-extrabold inline-flex items-center justify-center shrink-0"
                        style="background-color: {{ auth()->user()->avatarColor() }}"
                        aria-hidden="true"
                    >
                        {{ auth()->user()->initials() }}
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-extrabold text-[var(--f7-ink)] truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] font-mono text-[var(--f7-muted)] truncate">{{ auth()->user()->email }}</p>
                    </div>
                </div>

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
        <main class="flex-1 p-4 sm:p-6 {{ request()->routeIs('reviews.show') ? 'lg:p-6 max-w-[1600px]' : 'lg:p-8 max-w-7xl' }} w-full mx-auto">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>
