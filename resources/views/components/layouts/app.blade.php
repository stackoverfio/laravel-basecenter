<!DOCTYPE html>
<html lang="it" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Base Center' }}</title>
    <script>
        (() => {
            const stored = localStorage.getItem('theme');
            const dark = stored ? stored === 'dark' : true;
            document.documentElement.classList.toggle('dark', dark);
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ dark: document.documentElement.classList.contains('dark') }" class="min-h-full antialiased">
    <div class="mx-auto w-full max-w-7xl px-4 pb-12 pt-6 sm:px-6 lg:px-8">
        <header class="glass-header mb-6 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-white/20 bg-white/10">
                    <svg viewBox="0 0 24 24" class="h-5 w-5 text-main" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v3m0 12v3m9-9h-3M6 12H3m14.364 6.364-2.121-2.121M8.757 8.757 6.636 6.636m10.728 0-2.121 2.121M8.757 15.243l-2.121 2.121" />
                        <circle cx="12" cy="12" r="3.5" />
                    </svg>
                </span>
                <div>
                <p class="muted-text text-xs uppercase tracking-[0.24em]">Base Center</p>
                <h1 class="text-main text-lg font-semibold sm:text-xl">{{ $heading ?? 'Dashboard' }}</h1>
                </div>
            </div>
            <nav class="flex items-center gap-2 text-sm">
                <a href="{{ route('dashboard') }}" class="rounded-lg px-3 py-2 {{ request()->routeIs('dashboard') ? 'bg-white/12 text-main' : 'muted-text hover:bg-white/5' }}">Home</a>
                <a href="{{ route('editor.index') }}" class="rounded-lg px-3 py-2 {{ request()->routeIs('editor.*') ? 'bg-white/12 text-main' : 'muted-text hover:bg-white/5' }}">Editor</a>
                <a href="{{ route('integrations.home-assistant.index') }}" class="rounded-lg px-3 py-2 {{ request()->routeIs('integrations.home-assistant.*') ? 'bg-white/12 text-main' : 'muted-text hover:bg-white/5' }}">Home Assistant</a>
                <button type="button"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/15 text-main hover:bg-white/5"
                        aria-label="Cambia tema"
                        @click="
                            dark = !dark;
                            document.documentElement.classList.toggle('dark', dark);
                            localStorage.setItem('theme', dark ? 'dark' : 'light');
                        ">
                    <svg x-show="dark" viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.5m0 13V21m9-9h-2.5M5.5 12H3m14.864 6.364-1.768-1.768M7.904 7.904 6.136 6.136m11.728 0-1.768 1.768M7.904 16.096l-1.768 1.768" />
                        <circle cx="12" cy="12" r="3.5" />
                    </svg>
                    <svg x-show="!dark" viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 1 0 9.8 9.8Z" />
                    </svg>
                </button>
            </nav>
        </header>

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
    </div>
</body>
</html>
