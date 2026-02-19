@php
    $colorSwatches = [
        'slate' => 'bg-slate-500',
        'sky' => 'bg-sky-500',
        'blue' => 'bg-blue-500',
        'teal' => 'bg-teal-500',
        'emerald' => 'bg-emerald-500',
        'lime' => 'bg-lime-500',
        'amber' => 'bg-amber-500',
        'orange' => 'bg-orange-500',
        'rose' => 'bg-rose-500',
        'violet' => 'bg-violet-500',
        'cyan' => 'bg-cyan-500',
        'fuchsia' => 'bg-fuchsia-500',
    ];
@endphp

<div class="section-stack">
    <section class="glass-panel sm:p-5">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="text-main text-base font-semibold">Home Assistant API</h2>
            @if ($lastCheckedAt)
                <p class="muted-text text-xs">Ultimo check: {{ $lastCheckedAt }}</p>
            @endif
        </div>

        <form wire:submit="saveConfig" class="space-y-3">
            <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,3fr)_minmax(0,7fr)_minmax(220px,2fr)] lg:items-end">
            <label>
                <span class="muted-text mb-1 block text-xs font-medium">Base URL</span>
                <input type="url" required class="input" placeholder="https://homeassistant.local:8123" wire:model="configForm.base_url" />
                @error('configForm.base_url') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
            </label>

            <label>
                <span class="muted-text mb-1 block text-xs font-medium">Long-Lived Access Token</span>
                <input type="password"
                       class="input"
                       placeholder="{{ $hasSavedToken ? '**************** (token gia salvato)' : 'Inserisci token Home Assistant' }}"
                       wire:model="configForm.access_token" />
                <p class="muted-text mt-1 text-xs">Lascia vuoto per mantenere il token attuale.</p>
                @error('configForm.access_token') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
            </label>

            <label class="check-field h-12 flex items-center justify-between gap-3">
                <span class="min-w-0">
                    <span class="block text-sm text-main">Stato API</span>
                    <span class="muted-text block text-xs">Abilita integrazione HA</span>
                </span>
                <span class="inline-flex items-center gap-2">
                    <span class="text-xs font-semibold {{ $configForm['enabled'] ? 'text-emerald-300' : 'text-slate-400' }}">
                        {{ $configForm['enabled'] ? 'ON' : 'OFF' }}
                    </span>
                    <button type="button"
                            role="switch"
                            aria-label="Attiva integrazione Home Assistant"
                            aria-checked="{{ $configForm['enabled'] ? 'true' : 'false' }}"
                            wire:click="toggleConfigEnabled"
                            @class([
                                'ui-switch',
                                'ui-switch-on' => $configForm['enabled'],
                                'ui-switch-off' => ! $configForm['enabled'],
                            ])>
                        <span @class([
                            'ui-switch-thumb',
                            'ui-switch-thumb-on' => $configForm['enabled'],
                            'ui-switch-thumb-off' => ! $configForm['enabled'],
                        ])></span>
                    </button>
                </span>
            </label>
            </div>

            <button class="btn-primary w-full" type="submit">Salva impostazioni</button>
        </form>

        @if ($lastError)
            <p class="mt-3 text-xs text-rose-700 dark:text-rose-300">Errore ultimo check: {{ $lastError }}</p>
        @endif
    </section>

    <section class="glass-panel sm:p-5">
        <h3 class="text-main text-sm font-semibold">Integrazione</h3>
        <p class="muted-text mt-2 text-sm">
            Dopo aver salvato la configurazione API, usa la sezione
            <a class="underline" href="{{ route('integrations.home-assistant.index') }}">Home Assistant</a>
            per scegliere le entita da aggiungere alla dashboard.
        </p>
    </section>

    <section class="glass-panel sm:p-5">
        <div class="mb-4">
            <h3 class="text-main text-sm font-semibold">Preferenze Dashboard</h3>
            <p class="muted-text mt-1 text-xs">
                Attiva o disattiva i filtri in <strong>Status Widgets</strong>. Anche se attivi, i filtri compaiono solo quando ci sono almeno 2 categorie utili.
            </p>
        </div>

        <form class="space-y-3">
            <label class="check-field flex items-center justify-between gap-4">
                <span class="min-w-0">
                    <span class="block text-sm text-main">Filtri widget</span>
                    <span class="muted-text block text-xs">
                        Mostra filtri solo se le condizioni sono soddisfatte (minimo 2 categorie visibili).
                    </span>
                </span>
                <span class="inline-flex items-center gap-2">
                    <span class="text-xs font-semibold {{ $uiForm['show_widget_filters'] ? 'text-emerald-300' : 'text-slate-400' }}">
                        {{ $uiForm['show_widget_filters'] ? 'ON' : 'OFF' }}
                    </span>
                    <button type="button"
                            role="switch"
                            aria-label="Mostra filtri widget"
                            aria-checked="{{ $uiForm['show_widget_filters'] ? 'true' : 'false' }}"
                            wire:click="toggleWidgetFilters"
                            @class([
                                'ui-switch',
                                'ui-switch-on' => $uiForm['show_widget_filters'],
                                'ui-switch-off' => ! $uiForm['show_widget_filters'],
                            ])>
                        <span @class([
                            'ui-switch-thumb',
                            'ui-switch-thumb-on' => $uiForm['show_widget_filters'],
                            'ui-switch-thumb-off' => ! $uiForm['show_widget_filters'],
                        ])></span>
                    </button>
                </span>
            </label>
        </form>
    </section>

    <section class="glass-panel sm:p-5">
        <div class="mb-4">
            <h3 class="text-main text-sm font-semibold">Default Colore Shortcut per Icona</h3>
            <p class="muted-text mt-1 text-xs">Quando scegli un'icona in creazione shortcut, il colore viene precompilato automaticamente.</p>
        </div>

        <div class="space-y-3">
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($shortcutIcons as $iconName)
                    <label class="check-field justify-between gap-3">
                        <span class="inline-flex items-center gap-2">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-white/15 bg-white/[0.04]">
                                <x-shortcut-icon :name="$iconName" class="h-4 w-4" />
                            </span>
                            <span class="text-sm text-main">{{ $iconName }}</span>
                        </span>
                        <span class="relative" x-data="{ open: false }">
                            <button type="button"
                                    class="input inline-flex w-32 items-center justify-between gap-2 py-1.5 text-left"
                                    @click="open = !open">
                                <span class="inline-flex items-center gap-2">
                                    <span class="h-3 w-3 rounded-full {{ $colorSwatches[$shortcutIconColorForm[$iconName] ?? 'slate'] ?? 'bg-slate-500' }}"></span>
                                    <span class="text-sm capitalize">{{ $shortcutIconColorForm[$iconName] ?? 'slate' }}</span>
                                </span>
                                <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.16l3.71-3.93a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                </svg>
                            </button>
                            <div x-cloak
                                 x-show="open"
                                 x-transition.opacity
                                 @click.outside="open = false"
                                 class="glass-popover dropdown-popover absolute right-0 z-40 mt-2 w-40 space-y-1">
                                @foreach ($shortcutColors as $colorName)
                                    <button type="button"
                                            class="inline-flex w-full items-center justify-between rounded-lg px-2 py-1.5 text-sm text-main transition hover:bg-white/[0.08]"
                                            wire:click="setShortcutIconColor('{{ $iconName }}', '{{ $colorName }}')"
                                            @click="open = false">
                                        <span class="inline-flex items-center gap-2">
                                            <span class="h-3 w-3 rounded-full {{ $colorSwatches[$colorName] ?? 'bg-slate-500' }}"></span>
                                            <span class="capitalize">{{ $colorName }}</span>
                                        </span>
                                        @if (($shortcutIconColorForm[$iconName] ?? 'slate') === $colorName)
                                            <span class="text-xs text-emerald-300">✓</span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </span>
                    </label>
                @endforeach
            </div>
            <p class="muted-text text-xs">Salvataggio automatico al click sul colore.</p>
        </div>
    </section>
</div>
