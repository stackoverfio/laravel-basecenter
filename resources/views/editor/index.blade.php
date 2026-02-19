<x-layouts.app :title="'Base Center - Editor'" :heading="'Editor / Config'">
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
        ];
    @endphp

    <div class="section-stack"
         x-data="{
            section: @js(request('section', 'shortcuts')),
            shortcutQuery: '',
            widgetQuery: '',
            contains(text, query) {
                return String(text || '').toLowerCase().includes(String(query || '').toLowerCase().trim());
            },
            shortcutMatches(title, url, icon, color) {
                const q = this.shortcutQuery;
                if (!q.trim()) return true;
                return this.contains(title, q) || this.contains(url, q) || this.contains(icon, q) || this.contains(color, q);
            },
            widgetMatches(key, title, type, endpoint) {
                const q = this.widgetQuery;
                if (!q.trim()) return true;
                return this.contains(key, q) || this.contains(title, q) || this.contains(type, q) || this.contains(endpoint, q);
            }
         }">
    <section class="toolbar-sticky space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap gap-2">
                <button type="button" class="tab-btn" :class="section === 'shortcuts' ? 'tab-btn-active' : ''" @click="section = 'shortcuts'">
                    Shortcuts ({{ $shortcuts->count() }})
                </button>
                <button type="button" class="tab-btn" :class="section === 'widgets' ? 'tab-btn-active' : ''" @click="section = 'widgets'">
                    Widgets ({{ $widgets->count() }})
                </button>
            </div>
            <p class="muted-text text-xs">Editor rapido con filtro live</p>
        </div>
        <div x-show="section === 'shortcuts'">
            <input type="text" class="input" x-model.debounce.200ms="shortcutQuery" placeholder="Filtra shortcuts per titolo, URL, icona o colore..." />
        </div>
        <div x-show="section === 'widgets'">
            <input type="text" class="input" x-model.debounce.200ms="widgetQuery" placeholder="Filtra widgets per key, titolo, tipo o endpoint..." />
        </div>
    </section>

    <div x-cloak x-show="section === 'shortcuts'" class="section-stack">
    <section class="glass-panel sm:p-5">
        <h2 class="mb-4 text-base font-semibold text-main">Aggiungi Shortcut</h2>

        <form method="POST" action="{{ route('editor.shortcuts.store') }}" class="grid grid-cols-1 gap-3 md:grid-cols-6" x-data="{ icon: 'link', color: 'slate', iconOpen: false, colorOpen: false }">
            @csrf
            <label class="md:col-span-2">
                <span class="muted-text mb-1 block text-xs font-medium">Titolo</span>
                <input name="title" placeholder="Home Assistant" required class="input" />
            </label>
            <label class="md:col-span-2">
                <span class="muted-text mb-1 block text-xs font-medium">URL</span>
                <input name="url" placeholder="https://..." required class="input" />
            </label>
            <input type="hidden" name="icon" x-model="icon" />
            <input type="hidden" name="color" x-model="color" />
            <div class="relative md:col-span-2" @click.outside="iconOpen = false">
                <p class="mb-1 text-xs font-medium muted-text">Icona</p>
                <button type="button" @click="iconOpen = !iconOpen" class="input flex items-center justify-between">
                    <span class="inline-flex items-center gap-2">
                        @foreach ($shortcutIcons as $iconName)
                            <span x-show="icon === '{{ $iconName }}'" class="inline-flex items-center gap-2">
                                <x-shortcut-icon :name="$iconName" class="h-4 w-4" />
                                <span class="text-xs">{{ $iconName }}</span>
                            </span>
                        @endforeach
                    </span>
                    <span class="text-xs text-slate-500">▼</span>
                </button>
                <div x-show="iconOpen" x-transition class="absolute z-20 mt-1 w-full glass-popover">
                    <div class="grid grid-cols-4 gap-2">
                        @foreach ($shortcutIcons as $iconName)
                            <button type="button" title="{{ $iconName }}" @click="icon = '{{ $iconName }}'; iconOpen = false" class="inline-flex h-9 items-center justify-center rounded-lg border"
                                    :class="icon === '{{ $iconName }}' ? 'border-sky-500 bg-sky-50 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300' : 'border-slate-300 text-slate-600 dark:border-slate-700 dark:text-slate-300'">
                                <x-shortcut-icon :name="$iconName" class="h-4 w-4" />
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="relative md:col-span-1" @click.outside="colorOpen = false">
                <p class="mb-1 text-xs font-medium muted-text">Colore</p>
                <button type="button" @click="colorOpen = !colorOpen" class="input flex items-center justify-between">
                    <span class="inline-flex items-center gap-2">
                        <span class="h-3 w-3 rounded-full" :class="{
                            '{{ $colorSwatches['slate'] }}': color === 'slate',
                            '{{ $colorSwatches['sky'] }}': color === 'sky',
                            '{{ $colorSwatches['blue'] }}': color === 'blue',
                            '{{ $colorSwatches['teal'] }}': color === 'teal',
                            '{{ $colorSwatches['emerald'] }}': color === 'emerald',
                            '{{ $colorSwatches['lime'] }}': color === 'lime',
                            '{{ $colorSwatches['amber'] }}': color === 'amber',
                            '{{ $colorSwatches['orange'] }}': color === 'orange',
                            '{{ $colorSwatches['rose'] }}': color === 'rose',
                            '{{ $colorSwatches['violet'] }}': color === 'violet'
                        }"></span>
                        <span class="text-xs capitalize" x-text="color"></span>
                    </span>
                    <span class="text-xs text-slate-500">▼</span>
                </button>
                <div x-show="colorOpen" x-transition class="absolute z-20 mt-1 w-full glass-popover">
                    <div class="grid grid-cols-5 gap-2">
                        @foreach ($shortcutColors as $colorName)
                            <button type="button" title="{{ $colorName }}" @click="color = '{{ $colorName }}'; colorOpen = false" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border"
                                    :class="color === '{{ $colorName }}' ? 'border-sky-500' : 'border-slate-300 dark:border-slate-700'">
                                <span class="h-5 w-5 rounded-full {{ $colorSwatches[$colorName] }}"></span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
            <label>
                <span class="muted-text mb-1 block text-xs font-medium">Ordine</span>
                <input type="number" min="0" name="order" placeholder="10" required value="0" class="input" />
            </label>
            <label class="check-field">
                <input type="checkbox" name="enabled" value="1" checked class="h-4 w-4 rounded border-slate-400 bg-slate-100 dark:border-slate-600 dark:bg-slate-800" />
                Enabled
            </label>
            <button class="btn-primary md:col-span-6" type="submit">Aggiungi Shortcut</button>
        </form>
        <p class="muted-text mt-3 text-xs">`Ordine` decide la posizione nella dashboard: valori bassi prima. 10/20/30 sono step comodi per inserimenti futuri tra due elementi.</p>
    </section>

    <section>
        <h2 class="mb-3 text-base font-semibold text-main">Shortcuts</h2>
        <div class="space-y-3">
            @foreach ($shortcuts as $shortcut)
                <article class="glass-panel"
                         x-show="shortcutMatches(@js($shortcut->title), @js($shortcut->url), @js($shortcut->icon), @js($shortcut->color ?? ''))">
                    <form method="POST" action="{{ route('editor.shortcuts.update', $shortcut) }}" class="grid grid-cols-1 gap-3 lg:grid-cols-8" x-data="{ icon: '{{ $shortcut->icon }}', color: '{{ $shortcut->color ?? 'slate' }}', iconOpen: false, colorOpen: false }">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="icon" x-model="icon" />
                        <input type="hidden" name="color" x-model="color" />
                        <label class="lg:col-span-2">
                            <span class="muted-text mb-1 block text-xs font-medium">Titolo</span>
                            <input name="title" value="{{ $shortcut->title }}" required class="input" />
                        </label>
                        <label class="lg:col-span-2">
                            <span class="muted-text mb-1 block text-xs font-medium">URL</span>
                            <input name="url" value="{{ $shortcut->url }}" required class="input" />
                        </label>
                        <div class="relative lg:col-span-2" @click.outside="iconOpen = false">
                            <p class="mb-1 text-xs font-medium muted-text">Icona</p>
                            <button type="button" @click="iconOpen = !iconOpen" class="input flex items-center justify-between">
                                <span class="inline-flex items-center gap-2">
                                    @foreach ($shortcutIcons as $iconName)
                                        <span x-show="icon === '{{ $iconName }}'" class="inline-flex items-center gap-2">
                                            <x-shortcut-icon :name="$iconName" class="h-4 w-4" />
                                            <span class="text-xs">{{ $iconName }}</span>
                                        </span>
                                    @endforeach
                                </span>
                                <span class="text-xs text-slate-500">▼</span>
                            </button>
                            <div x-show="iconOpen" x-transition class="absolute z-20 mt-1 w-full glass-popover">
                                <div class="grid grid-cols-4 gap-2">
                                    @foreach ($shortcutIcons as $iconName)
                                        <button type="button" title="{{ $iconName }}" @click="icon = '{{ $iconName }}'; iconOpen = false" class="inline-flex h-9 items-center justify-center rounded-lg border"
                                                :class="icon === '{{ $iconName }}' ? 'border-sky-500 bg-sky-50 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300' : 'border-slate-300 text-slate-600 dark:border-slate-700 dark:text-slate-300'">
                                            <x-shortcut-icon :name="$iconName" class="h-4 w-4" />
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="relative" @click.outside="colorOpen = false">
                            <p class="mb-1 text-xs font-medium muted-text">Colore</p>
                            <button type="button" @click="colorOpen = !colorOpen" class="input flex items-center justify-between">
                                <span class="inline-flex items-center gap-2">
                                    <span class="h-3 w-3 rounded-full" :class="{
                                        '{{ $colorSwatches['slate'] }}': color === 'slate',
                                        '{{ $colorSwatches['sky'] }}': color === 'sky',
                                        '{{ $colorSwatches['blue'] }}': color === 'blue',
                                        '{{ $colorSwatches['teal'] }}': color === 'teal',
                                        '{{ $colorSwatches['emerald'] }}': color === 'emerald',
                                        '{{ $colorSwatches['lime'] }}': color === 'lime',
                                        '{{ $colorSwatches['amber'] }}': color === 'amber',
                                        '{{ $colorSwatches['orange'] }}': color === 'orange',
                                        '{{ $colorSwatches['rose'] }}': color === 'rose',
                                        '{{ $colorSwatches['violet'] }}': color === 'violet'
                                    }"></span>
                                    <span class="text-xs capitalize" x-text="color"></span>
                                </span>
                                <span class="text-xs text-slate-500">▼</span>
                            </button>
                            <div x-show="colorOpen" x-transition class="absolute z-20 mt-1 w-full glass-popover">
                                <div class="grid grid-cols-5 gap-2">
                                    @foreach ($shortcutColors as $colorName)
                                        <button type="button" title="{{ $colorName }}" @click="color = '{{ $colorName }}'; colorOpen = false" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border"
                                                :class="color === '{{ $colorName }}' ? 'border-sky-500' : 'border-slate-300 dark:border-slate-700'">
                                            <span class="h-5 w-5 rounded-full {{ $colorSwatches[$colorName] }}"></span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <label>
                            <span class="muted-text mb-1 block text-xs font-medium">Ordine</span>
                            <input type="number" min="0" name="order" value="{{ $shortcut->order }}" required class="input" />
                        </label>
                        <label class="check-field">
                            <input type="checkbox" name="enabled" value="1" {{ $shortcut->enabled ? 'checked' : '' }} class="h-4 w-4 rounded border-slate-400 bg-slate-100 dark:border-slate-600 dark:bg-slate-800" />
                            Enabled
                        </label>
                        <button class="btn-primary inline-flex items-center justify-center gap-2" type="submit">
                            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Salva
                        </button>
                    </form>
                    <div class="mt-3 flex gap-2">
                        <form method="POST" action="{{ route('editor.shortcuts.toggle', $shortcut) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn-secondary inline-flex items-center gap-2" type="submit">
                                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                {{ $shortcut->enabled ? 'Disabilita' : 'Abilita' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('editor.shortcuts.destroy', $shortcut) }}" onsubmit="return confirm('Eliminare shortcut?');">
                            @csrf
                            @method('DELETE')
                            <button class="btn-danger inline-flex items-center gap-2" type="submit">
                                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14"/></svg>
                                Elimina
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
    </div>

    <div x-cloak x-show="section === 'widgets'" class="section-stack">
    <section class="glass-panel sm:p-5">
        <h2 class="mb-4 text-base font-semibold text-main">Aggiungi Widget</h2>
        <p class="mb-3 text-xs muted-text">Per `ha_entity`, inserisci in `endpoint_url` l'entity_id (es. sensor.temperature).</p>

        <form method="POST" action="{{ route('editor.widgets.store') }}" class="grid grid-cols-1 gap-3 md:grid-cols-7">
            @csrf
            <label>
                <span class="muted-text mb-1 block text-xs font-medium">Key</span>
                <input name="key" placeholder="cpu_load" required class="input" />
            </label>
            <label class="md:col-span-2">
                <span class="muted-text mb-1 block text-xs font-medium">Titolo</span>
                <input name="title" placeholder="CPU Load" required class="input" />
            </label>
            <label>
                <span class="muted-text mb-1 block text-xs font-medium">Tipo</span>
                <select name="type" class="input" required>
                    <option value="json">json</option>
                    <option value="ha_entity">ha_entity</option>
                </select>
            </label>
            <label class="md:col-span-2">
                <span class="muted-text mb-1 block text-xs font-medium">Endpoint / Entity ID</span>
                <input name="endpoint_url" placeholder="https://... oppure sensor.nome" class="input" />
            </label>
            <label>
                <span class="muted-text mb-1 block text-xs font-medium">Refresh (sec)</span>
                <input type="number" min="5" name="refresh_seconds" value="30" required class="input" />
            </label>
            <label>
                <span class="muted-text mb-1 block text-xs font-medium">Ordine</span>
                <input type="number" min="0" name="order" value="0" required class="input" />
            </label>
            <label class="check-field">
                <input type="checkbox" name="enabled" value="1" checked class="h-4 w-4 rounded border-slate-400 bg-slate-100 dark:border-slate-600 dark:bg-slate-800" />
                Enabled
            </label>
            <button class="btn-primary md:col-span-7" type="submit">Aggiungi Widget</button>
        </form>
        <p class="muted-text mt-3 text-xs">`Ordine` decide la posizione nella dashboard: valori bassi prima (es. 10, 20, 30...).</p>
    </section>

    <section>
        <h2 class="mb-3 text-base font-semibold text-main">Widgets</h2>
        <div class="space-y-3">
            @foreach ($widgets as $widget)
                <article class="glass-panel"
                         x-show="widgetMatches(@js($widget->key), @js($widget->title), @js($widget->type), @js($widget->endpoint_url))">
                    <form method="POST" action="{{ route('editor.widgets.update', $widget) }}" class="grid grid-cols-1 gap-3 lg:grid-cols-9">
                        @csrf
                        @method('PUT')
                        <label>
                            <span class="muted-text mb-1 block text-xs font-medium">Key</span>
                            <input name="key" value="{{ $widget->key }}" required class="input" />
                        </label>
                        <label class="lg:col-span-2">
                            <span class="muted-text mb-1 block text-xs font-medium">Titolo</span>
                            <input name="title" value="{{ $widget->title }}" required class="input" />
                        </label>
                        <label>
                            <span class="muted-text mb-1 block text-xs font-medium">Tipo</span>
                            <select name="type" class="input" required>
                                <option value="json" {{ $widget->type === 'json' ? 'selected' : '' }}>json</option>
                                <option value="ha_entity" {{ $widget->type === 'ha_entity' ? 'selected' : '' }}>ha_entity</option>
                            </select>
                        </label>
                        <label class="lg:col-span-2">
                            <span class="muted-text mb-1 block text-xs font-medium">Endpoint / Entity ID</span>
                            <input name="endpoint_url" value="{{ $widget->endpoint_url }}" class="input" />
                        </label>
                        <label>
                            <span class="muted-text mb-1 block text-xs font-medium">Refresh (sec)</span>
                            <input type="number" min="5" name="refresh_seconds" value="{{ $widget->refresh_seconds }}" required class="input" />
                        </label>
                        <label>
                            <span class="muted-text mb-1 block text-xs font-medium">Ordine</span>
                            <input type="number" min="0" name="order" value="{{ $widget->order }}" required class="input" />
                        </label>
                        <label class="check-field">
                            <input type="checkbox" name="enabled" value="1" {{ $widget->enabled ? 'checked' : '' }} class="h-4 w-4 rounded border-slate-400 bg-slate-100 dark:border-slate-600 dark:bg-slate-800" />
                            Enabled
                        </label>
                        <button class="btn-primary inline-flex items-center justify-center gap-2" type="submit">
                            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Salva
                        </button>
                    </form>
                    <div class="mt-3 flex gap-2">
                        <form method="POST" action="{{ route('editor.widgets.toggle', $widget) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn-secondary inline-flex items-center gap-2" type="submit">
                                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                {{ $widget->enabled ? 'Disabilita' : 'Abilita' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('editor.widgets.destroy', $widget) }}" onsubmit="return confirm('Eliminare widget?');">
                            @csrf
                            @method('DELETE')
                            <button class="btn-danger inline-flex items-center gap-2" type="submit">
                                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14"/></svg>
                                Elimina
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
    </div>
    </div>
</x-layouts.app>
