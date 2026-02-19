<!DOCTYPE html>
<html lang="it" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Base Center' }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.svg') }}">
    <script>
        (() => {
            const stored = localStorage.getItem('theme');
            const dark = stored ? stored === 'dark' : true;
            document.documentElement.classList.toggle('dark', dark);
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body x-data="{ dark: document.documentElement.classList.contains('dark') }" class="min-h-full antialiased">
    @php
        $isDashboardRoute = request()->routeIs('dashboard');
        $isEditorMode = $isDashboardRoute && request()->query('mode') === 'editor';
        $isHomeAssistantPage = request()->routeIs('integrations.home-assistant.*');
        $isSettingsPage = request()->routeIs('settings.*');
    @endphp
    <div class="mx-auto w-full max-w-7xl px-4 pb-12 pt-6 sm:px-6 lg:px-8">
        <header class="glass-header sticky top-3 z-30 mb-6 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('dashboard') }}" class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-white/20 bg-white/10" title="Torna alla dashboard" aria-label="Torna alla dashboard">
                    <svg viewBox="0 0 24 24" class="h-5 w-5 text-main" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v3m0 12v3m9-9h-3M6 12H3m14.364 6.364-2.121-2.121M8.757 8.757 6.636 6.636m10.728 0-2.121 2.121M8.757 15.243l-2.121 2.121" />
                        <circle cx="12" cy="12" r="3.5" />
                    </svg>
                </a>
                <div>
                <p class="muted-text text-xs uppercase tracking-[0.24em]">Base Center</p>
                <h1 class="text-main text-lg font-semibold sm:text-xl">{{ $heading ?? 'Dashboard' }}</h1>
                </div>
            </div>
            <nav class="flex items-center gap-2 text-sm">
                @if ($isEditorMode || $isHomeAssistantPage || $isSettingsPage)
                    <a href="{{ route('dashboard') }}"
                       class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/15 text-main hover:bg-white/5"
                       title="Chiudi e torna alla dashboard"
                       aria-label="Chiudi e torna alla dashboard">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6 6 18" />
                        </svg>
                    </a>
                @endif

                @if (! $isEditorMode && ! $isSettingsPage)
                    <a href="{{ route('dashboard', ['mode' => 'editor']) }}"
                       class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/15 text-main hover:bg-white/5"
                       title="Apri editor"
                       aria-label="Apri editor">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 20h4l10-10a2.121 2.121 0 0 0-3-3L5 17v3Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6.5 17.5 10.5" />
                        </svg>
                    </a>
                @endif

                @if (! $isSettingsPage)
                    <a href="{{ route('settings.index') }}"
                       class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/15 text-main hover:bg-white/5"
                       title="Impostazioni"
                       aria-label="Impostazioni">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.08a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.08a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.08a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z" />
                        </svg>
                    </a>
                @endif

                <button type="button"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/15 text-main hover:bg-white/5"
                        title="Cambia tema"
                        aria-label="Cambia tema"
                        @click="
                            dark = !dark;
                            document.documentElement.classList.toggle('dark', dark);
                            localStorage.setItem('theme', dark ? 'dark' : 'light');
                        ">
                    <svg x-cloak x-show="dark" viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.5m0 13V21m9-9h-2.5M5.5 12H3m14.864 6.364-1.768-1.768M7.904 7.904 6.136 6.136m11.728 0-1.768 1.768M7.904 16.096l-1.768 1.768" />
                        <circle cx="12" cy="12" r="3.5" />
                    </svg>
                    <svg x-cloak x-show="!dark" viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 1 0 9.8 9.8Z" />
                    </svg>
                </button>
            </nav>
        </header>

        @if ($isDashboardRoute && ! $isEditorMode && ! $isHomeAssistantPage && ! $isSettingsPage)
            <section class="google-search-floating mb-8"
                     x-data="{ query: '' }">
                <div class="google-search-brand" aria-hidden="true">
                    <img src="{{ asset('media/google-logo.svg') }}" alt="" class="google-search-brand-logo" />
                </div>
                <form class="google-search-form"
                      @submit.prevent="
                        const value = query.trim();
                        if (!value) return;
                        window.open(`https://www.google.com/search?q=${encodeURIComponent(value)}`, '_blank', 'noopener');
                        query = '';
                      ">
                    <input type="text"
                           class="google-search-input"
                           x-model="query"
                           placeholder="Cerca su Google..."
                           autocomplete="off"
                           aria-label="Cerca su Google" />
                    <button type="submit" class="google-search-submit" aria-label="Avvia ricerca Google">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z" />
                        </svg>
                    </button>
                </form>
            </section>
        @endif

        @if (session('status'))
            <div x-data="{ show: true }"
                 x-init="setTimeout(() => show = false, 2600)"
                 x-show="show"
                 x-transition.opacity.duration.250ms
                 class="toast"
                 role="status"
                 aria-live="polite">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-rose-500/35 bg-rose-500/12 px-4 py-3 text-sm text-rose-200">
                <ul class="space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{ $slot }}

        <div class="h-10 sm:h-12"></div>
        <div class="flex flex-col items-center">
            <footer class="glass-panel w-full max-w-3xl py-4 text-xs leading-relaxed text-center">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="muted-text text-center" style="text-align: center;">
                        Il progetto è completamente Open Source, realizzato da StackOverFio in modalità #vibecoding.
                        <br>
                        Se ti è utile, contribuisci con idee, issue o PR: ogni miglioramento rende Base Center più smart per tutti!
                    </p>
                </div>
            </footer>
            <p class="mt-2 text-center text-xs">
                <a href="https://github.com/stackoverfio" target="_blank" rel="noopener noreferrer" class="text-main underline">
                    github.com/stackoverfio
                </a>
            </p>
        </div>
    </div>
    @livewireScriptConfig
</body>
</html>
