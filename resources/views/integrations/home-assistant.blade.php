<x-layouts.app :title="'Base Center - Home Assistant'" :heading="'Integrazione Home Assistant'">
    @php
        $entities = collect(data_get($discovery, 'integrable_entities', []));
        $groups = $entities->groupBy('domain')->sortKeys();
        $groupsByDevice = $entities
            ->groupBy('device_key')
            ->map(function (\Illuminate\Support\Collection $items): array {
                $sorted = $items->sortBy([
                    ['domain', 'asc'],
                    ['friendly_name', 'asc'],
                ])->values();

                return [
                    'name' => (string) data_get($sorted->first(), 'device_name', 'Dispositivo'),
                    'items' => $sorted,
                ];
            })
            ->sortBy(fn (array $group) => mb_strtolower($group['name']))
            ->values();
        $domainMeta = [
            'person' => ['label' => 'Persone', 'chip' => 'PER', 'style' => 'border-indigo-300 dark:border-indigo-700/50 text-indigo-700 dark:text-indigo-300'],
            'device_tracker' => ['label' => 'Tracker', 'chip' => 'TRK', 'style' => 'border-indigo-300 dark:border-indigo-700/50 text-indigo-700 dark:text-indigo-300'],
            'sensor' => ['label' => 'Sensori', 'chip' => 'SNS', 'style' => 'border-emerald-300 dark:border-emerald-700/50 text-emerald-700 dark:text-emerald-300'],
            'binary_sensor' => ['label' => 'Binary', 'chip' => 'BIN', 'style' => 'border-amber-300 dark:border-amber-700/50 text-amber-700 dark:text-amber-300'],
            'switch' => ['label' => 'Switch', 'chip' => 'SW', 'style' => 'border-sky-300 dark:border-sky-700/50 text-sky-700 dark:text-sky-300'],
            'light' => ['label' => 'Luci', 'chip' => 'LGT', 'style' => 'border-yellow-300 dark:border-yellow-700/50 text-yellow-700 dark:text-yellow-300'],
            'climate' => ['label' => 'Clima', 'chip' => 'CLM', 'style' => 'border-cyan-300 dark:border-cyan-700/50 text-cyan-700 dark:text-cyan-300'],
            'cover' => ['label' => 'Cover', 'chip' => 'CVR', 'style' => 'border-violet-300 dark:border-violet-700/50 text-violet-700 dark:text-violet-300'],
            'fan' => ['label' => 'Ventole', 'chip' => 'FAN', 'style' => 'border-orange-300 dark:border-orange-700/50 text-orange-700 dark:text-orange-300'],
        ];
    @endphp

    <section class="glass-panel mb-6 sm:p-5">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-main text-base font-semibold">Connessione API</h2>
            @if ($config?->last_checked_at)
                <p class="muted-text text-xs">Ultimo check: {{ $config->last_checked_at->format('H:i:s') }}</p>
            @endif
        </div>

        <form method="POST" action="{{ route('integrations.home-assistant.save') }}" class="grid grid-cols-1 gap-3 md:grid-cols-6">
            @csrf
            <label class="md:col-span-3">
                <span class="muted-text mb-1 block text-xs font-medium">Base URL</span>
                <input name="base_url" type="url" required class="input" placeholder="https://homeassistant.local:8123" value="{{ old('base_url', $config?->base_url) }}" />
            </label>
            <label class="md:col-span-2">
                <span class="muted-text mb-1 block text-xs font-medium">Long-Lived Access Token</span>
                <input name="access_token" type="password" class="input" placeholder="Lascia vuoto per mantenere quello attuale" />
            </label>
            <label class="check-field">
                <input type="checkbox" name="enabled" value="1" {{ old('enabled', $config?->enabled ?? true) ? 'checked' : '' }} class="h-4 w-4 rounded border-slate-400 bg-slate-100 dark:border-slate-600 dark:bg-slate-800" />
                Attiva
            </label>
            <button class="btn-primary md:col-span-6" type="submit">Salva</button>
        </form>

        @if ($config?->last_error)
            <p class="mt-3 text-xs text-rose-700 dark:text-rose-300">Errore ultimo check: {{ $config->last_error }}</p>
        @endif
    </section>

    <section x-data="{ activeStatus: 'all', activeType: 'all', matches(enabled, type) { return (this.activeStatus === 'all' || (this.activeStatus === 'enabled' ? enabled : !enabled)) && (this.activeType === 'all' || this.activeType === type); } }"
             class="glass-panel mb-6 sm:p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-main text-base font-semibold">Widget Personalizzati</h2>
                <p class="muted-text text-xs">Anteprima live dei widget già creati in Base.</p>
            </div>
            <a href="{{ route('editor.index') }}" class="btn-secondary">Apri Editor</a>
        </div>

        <div class="mb-2 flex flex-wrap gap-2">
            <button type="button"
                    class="tab-btn"
                    :class="activeStatus === 'all' ? 'tab-btn-active' : ''"
                    @click="activeStatus = 'all'">
                Tutti ({{ $customWidgets->count() }})
            </button>
            <button type="button"
                    class="tab-btn"
                    :class="activeStatus === 'enabled' ? 'tab-btn-active' : ''"
                    @click="activeStatus = 'enabled'">
                Attivi ({{ $customWidgets->where('enabled', true)->count() }})
            </button>
            <button type="button"
                    class="tab-btn"
                    :class="activeStatus === 'disabled' ? 'tab-btn-active' : ''"
                    @click="activeStatus = 'disabled'">
                Disattivati ({{ $customWidgets->where('enabled', false)->count() }})
            </button>
        </div>

        <div class="mb-4 flex flex-wrap gap-2">
            <button type="button"
                    class="tab-btn"
                    :class="activeType === 'all' ? 'tab-btn-active' : ''"
                    @click="activeType = 'all'">
                Tipi: Tutti
            </button>
            <button type="button"
                    class="tab-btn"
                    :class="activeType === 'ha_entity' ? 'tab-btn-active' : ''"
                    @click="activeType = 'ha_entity'">
                HA Entity
            </button>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3 sm:gap-4">
            @forelse ($customWidgets as $widget)
                <article x-data="widgetCard({ id: {{ $widget->id }}, title: @js($widget->title), type: @js($widget->type), refreshSeconds: {{ $widget->refresh_seconds }}, enabled: {{ $widget->enabled ? 'true' : 'false' }} })"
                         x-init="init()"
                        x-show="matches({{ $widget->enabled ? 'true' : 'false' }}, '{{ $widget->type }}')"
                        class="glass-panel"
                        :class="cardClass">
                    <div class="mb-3 grid grid-cols-[minmax(0,1fr)_auto] items-start gap-2">
                        <div class="flex min-w-0 items-start gap-2">
                            <span class="domain-chip" :class="domainChipClass" x-text="domainChipText"></span>
                            <h3 class="text-main text-sm font-semibold leading-snug break-words" x-text="title"></h3>
                        </div>
                        <span class="state-pill" :class="statusClass" x-text="stateLabel"></span>
                    </div>

                    <template x-if="state === 'pending'">
                        <div class="mb-3 space-y-2">
                            <div class="skeleton h-6 w-1/2"></div>
                            <div class="skeleton h-4 w-2/3"></div>
                        </div>
                    </template>
                    <p class="param-value mb-2" x-show="state !== 'pending'" :class="valueClass" x-text="valueText">Caricamento dati...</p>
                    <p class="muted-text mb-1 text-xs" x-show="state !== 'pending' && subText" x-text="subText"></p>
                    <div class="mb-2 grid grid-cols-2 gap-2" x-show="showMetrics">
                        <div class="rounded-lg border border-white/15 bg-white/[0.03] px-2 py-1.5">
                            <p class="muted-text text-[10px] uppercase tracking-wide" x-text="metricLeftLabel"></p>
                            <p class="text-main text-xs font-semibold" x-text="metricLeftValue"></p>
                        </div>
                        <div class="rounded-lg border border-white/15 bg-white/[0.03] px-2 py-1.5">
                            <p class="muted-text text-[10px] uppercase tracking-wide" x-text="metricRightLabel"></p>
                            <p class="text-main text-xs font-semibold" x-text="metricRightValue"></p>
                        </div>
                    </div>
                    <div class="mb-2" x-show="showProgress">
                        <div class="muted-text mb-1 flex items-center justify-between text-[10px] uppercase tracking-wide">
                            <span x-text="progressLabel"></span>
                            <span x-text="`${progressValue}%`"></span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-white/15">
                            <div class="h-full rounded-full bg-yellow-500 transition-all duration-300" :style="`width: ${progressValue}%`"></div>
                        </div>
                    </div>
                    <div class="mb-2 space-y-2" x-show="canControl && state !== 'pending'">
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="btn-secondary" :disabled="controlBusy" @click="sendAction(quickAction)">
                                <span x-show="!controlBusy" x-text="quickActionLabel"></span>
                                <span x-show="controlBusy" class="inline-flex items-center gap-1"><span class="spinner"></span>Invio</span>
                            </button>
                            <button type="button" class="btn-secondary" x-show="canDim || canColor" @click="controlPanelOpen = !controlPanelOpen">
                                <span x-text="controlPanelOpen ? 'Chiudi' : 'Controlli'"></span>
                            </button>
                        </div>
                        <div class="flex items-center gap-2" x-show="controlPanelOpen && canDim">
                            <input type="range"
                                   min="0"
                                   max="100"
                                   step="1"
                                   x-model.number="dimmerValue"
                                   @input="queueDimmerUpdate()"
                                   :disabled="controlBusy"
                                   class="w-full accent-yellow-500" />
                            <span class="muted-text w-12 text-right text-xs" x-text="`${dimmerValue}%`"></span>
                        </div>
                        <div class="flex items-center gap-2" x-show="controlPanelOpen && canColor">
                            <input type="color"
                                   x-model="colorHex"
                                   @input="queueColorUpdate()"
                                   :disabled="controlBusy"
                                   class="h-9 w-12 rounded border border-white/20 bg-white/10 p-1" />
                            <span class="muted-text text-xs" x-text="colorHex.toUpperCase()"></span>
                        </div>
                    </div>
                    <p class="muted-text text-xs" :title="metaTitle" x-text="metaText">Refresh</p>
                </article>
            @empty
                <p class="muted-text col-span-full rounded-xl border border-dashed border-white/20 px-4 py-6 text-sm">
                    Nessun widget personalizzato trovato.
                </p>
            @endforelse
        </div>
    </section>

    @if (! $config)
        <p class="muted-text rounded-xl border border-dashed border-white/20 px-4 py-6 text-sm">
            Configura URL e token per vedere le entita disponibili.
        </p>
    @elseif (! $discovery || ! ($discovery['ok'] ?? false))
        <p class="rounded-xl border border-rose-500/35 bg-rose-500/12 px-4 py-6 text-sm text-rose-200">
            {{ $discovery['error'] ?? 'Connessione non disponibile al momento.' }}
        </p>
    @else
        <section x-data="{
                activeTab: 'all',
                hideUnavailable: true,
                query: '',
                isUnavailable(state) { return String(state).toLowerCase() === 'unavailable'; },
                matches(domain, state) {
                    const tabMatch = this.activeTab === 'all' || this.activeTab === domain;
                    const availMatch = this.hideUnavailable ? !this.isUnavailable(state) : true;
                    return tabMatch && availMatch;
                },
                matchesQuery(name, entityId, deviceName) {
                    const q = this.query.trim().toLowerCase();
                    if (!q) return true;
                    return `${name} ${entityId} ${deviceName}`.toLowerCase().includes(q);
                },
            }" class="glass-panel sm:p-5">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-main text-base font-semibold">Entita Integrabili</h2>
                    <p class="muted-text text-xs">Toggle rapido per aggiungere/rimuovere widget in Base.</p>
                </div>
                <div class="muted-text rounded-xl border border-white/15 bg-white/[0.03] px-3 py-2 text-xs">
                    Totale: <span class="font-semibold">{{ $entities->count() }}</span>
                </div>
            </div>

            <div class="toolbar-sticky mb-4 space-y-3">
                <label class="block">
                    <span class="muted-text mb-1 block text-xs font-medium">Cerca entita o dispositivo</span>
                    <input type="text" class="input" x-model.debounce.200ms="query" placeholder="Es. Synology, temperature, sensor.cpu..." />
                </label>
                <div class="flex flex-wrap gap-2">
                    <button type="button"
                            class="tab-btn"
                            :class="activeTab === 'all' ? 'tab-btn-active' : ''"
                            @click="activeTab = 'all'">
                        Tutte ({{ $entities->count() }})
                    </button>
                    @foreach ($groups as $domain => $items)
                        @php($meta = $domainMeta[$domain] ?? ['label' => ucfirst($domain), 'chip' => strtoupper(substr($domain, 0, 3)), 'style' => ''])
                        <button type="button"
                                class="tab-btn"
                                :class="activeTab === '{{ $domain }}' ? 'tab-btn-active' : ''"
                                @click="activeTab = '{{ $domain }}'">
                            {{ $meta['label'] }} ({{ $items->count() }})
                        </button>
                    @endforeach
                    <button type="button"
                            class="tab-btn"
                            :class="hideUnavailable ? 'tab-btn-active' : ''"
                            @click="hideUnavailable = !hideUnavailable">
                        <span x-text="hideUnavailable ? 'Unavailable: nascosti' : 'Unavailable: visibili'"></span>
                    </button>
                </div>
            </div>

            <div class="space-y-6">
                @foreach ($groupsByDevice as $deviceGroup)
                    <section class="device-group">
                        <div class="mb-4 flex items-center justify-between gap-3 border-b border-white/10 pb-3">
                            <h3 class="text-main text-base font-semibold">{{ $deviceGroup['name'] }}</h3>
                            <span class="muted-text text-xs">{{ count($deviceGroup['items']) }} entita</span>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($deviceGroup['items'] as $entity)
                                @php($domain = $entity['domain'])
                                @php($meta = $domainMeta[$domain] ?? ['label' => ucfirst($domain), 'chip' => strtoupper(substr($domain, 0, 3)), 'style' => 'border-slate-300 dark:border-slate-800 text-slate-700 dark:text-slate-300'])
                                @php($existing = $haWidgets->get($entity['entity_id']))
                                <article x-show="matches('{{ $domain }}', @js($entity['state'])) && matchesQuery(@js($entity['friendly_name']), @js($entity['entity_id']), @js($deviceGroup['name']))"
                                         class="entity-card {{ $meta['style'] }}">
                                    <div class="mb-3 grid grid-cols-[minmax(0,1fr)_auto] items-start gap-2">
                                        <div class="flex min-w-0 items-start gap-2">
                                            <span class="domain-chip">{{ $meta['chip'] }}</span>
                                            <h4 class="text-main text-sm font-semibold leading-snug break-words">{{ $entity['friendly_name'] }}</h4>
                                        </div>
                                        <span class="state-pill">Online</span>
                                    </div>

                                    <p class="param-value mb-2">{{ $entity['state'] }} {{ $entity['unit'] }}</p>
                                    <details class="meta-details">
                                        <summary class="meta-summary">Dettagli</summary>
                                        <p class="mt-2" title="{{ $entity['entity_id'] }}">{{ $entity['entity_id'] }}</p>
                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                            <span class="cap-chip">{{ $meta['label'] }}</span>
                                            @if (data_get($entity, 'capabilities.controllable'))
                                                <span class="cap-chip">On/Off</span>
                                            @endif
                                            @if (data_get($entity, 'capabilities.supports_dimmer'))
                                                <span class="cap-chip">Dimmer</span>
                                            @endif
                                            @if (data_get($entity, 'capabilities.supports_color'))
                                                <span class="cap-chip">Colore</span>
                                            @endif
                                        </div>
                                    </details>

                                    <form method="POST" action="{{ route('integrations.home-assistant.widget-presets.toggle') }}" class="mt-3 flex items-center justify-between gap-3">
                                        @csrf
                                        <input type="hidden" name="entity_id" value="{{ $entity['entity_id'] }}" />
                                        <input type="hidden" name="title" value="{{ $entity['friendly_name'] }}" />
                                        <input type="hidden" name="refresh_seconds" value="15" />
                                        <span class="muted-text text-xs">{{ ($existing && $existing->enabled) ? 'In Base' : 'Aggiungi a Base' }}</span>
                                        <button type="submit"
                                                class="btn-plus-toggle {{ ($existing && $existing->enabled) ? 'btn-plus-toggle-active' : '' }}"
                                                title="{{ ($existing && $existing->enabled) ? 'Rimuovi da Base' : 'Aggiungi a Base' }}"
                                                aria-label="{{ ($existing && $existing->enabled) ? 'Rimuovi da Base' : 'Aggiungi a Base' }}">
                                            {{ ($existing && $existing->enabled) ? '✓' : '+' }}
                                        </button>
                                    </form>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.app>
