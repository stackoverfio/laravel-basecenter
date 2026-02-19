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
        'scene' => ['label' => 'Scene', 'chip' => 'SCN', 'style' => 'border-fuchsia-300 dark:border-fuchsia-700/50 text-fuchsia-700 dark:text-fuchsia-300'],
    ];
@endphp

<div>
    <section class="glass-panel mb-6 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-main text-base font-semibold">Integrazione Home Assistant</h2>
                <p class="muted-text text-xs">Gestione entita e widget da integrare in Base Center.</p>
            </div>
            <div class="flex items-center gap-2">
                @if ($lastCheckedAt)
                    <p class="muted-text text-xs">Ultimo check: {{ $lastCheckedAt }}</p>
                @endif
                <button type="button" class="btn-secondary" wire:click="refreshDiscovery">Ricarica</button>
                <a href="{{ route('settings.index') }}" class="btn-secondary">Impostazioni API</a>
            </div>
        </div>
        @if ($lastError)
            <p class="mt-3 text-xs text-rose-700 dark:text-rose-300">Errore ultimo check: {{ $lastError }}</p>
        @endif
    </section>

    @if (! $hasConfig)
        <p class="muted-text rounded-xl border border-dashed border-white/20 px-4 py-6 text-sm">
            Configura URL e token API in <a class="underline" href="{{ route('settings.index') }}">Impostazioni</a> per vedere le entita disponibili.
        </p>
    @elseif (! $configEnabled)
        <p class="muted-text rounded-xl border border-dashed border-white/20 px-4 py-6 text-sm">
            L'integrazione Home Assistant e disattivata. Riattivala da <a class="underline" href="{{ route('settings.index') }}">Impostazioni</a>.
        </p>
    @elseif (! $discovery || ! ($discovery['ok'] ?? false))
        <p class="rounded-xl border border-rose-500/35 bg-rose-500/12 px-4 py-6 text-sm text-rose-200">{{ $discovery['error'] ?? 'Connessione non disponibile al momento.' }}</p>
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
                deviceVisible(items) {
                    return items.some((item) =>
                        this.matches(item.domain, item.state) &&
                        this.matchesQuery(item.friendly_name, item.entity_id, item.device_name)
                    );
                },
            }" class="glass-panel sm:p-5">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-main text-base font-semibold">Entita Integrabili</h2>
                    <p class="muted-text text-xs">Toggle rapido per aggiungere/rimuovere widget in Base.</p>
                </div>
                <div class="muted-text rounded-xl border border-white/15 bg-white/[0.03] px-3 py-2 text-xs">Totale: <span class="font-semibold">{{ $entities->count() }}</span></div>
            </div>

            <div class="toolbar-sticky mb-4 space-y-3">
                <label class="block">
                    <span class="muted-text mb-1 block text-xs font-medium">Cerca entita o dispositivo</span>
                    <input type="text" class="input" x-model.debounce.200ms="query" placeholder="Es. Synology, temperature, sensor.cpu..." />
                </label>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="tab-btn" :class="activeTab === 'all' ? 'tab-btn-active' : ''" @click="activeTab = 'all'">Tutte ({{ $entities->count() }})</button>
                    @foreach ($groups as $domain => $items)
                        @php($meta = $domainMeta[$domain] ?? ['label' => ucfirst($domain), 'chip' => strtoupper(substr($domain, 0, 3)), 'style' => ''])
                        <button type="button" class="tab-btn" :class="activeTab === '{{ $domain }}' ? 'tab-btn-active' : ''" @click="activeTab = '{{ $domain }}'">{{ $meta['label'] }} ({{ $items->count() }})</button>
                    @endforeach
                    <button type="button" class="tab-btn" :class="hideUnavailable ? 'tab-btn-active' : ''" @click="hideUnavailable = !hideUnavailable"><span x-text="hideUnavailable ? 'Unavailable: nascosti' : 'Unavailable: visibili'"></span></button>
                </div>
            </div>

            <div class="space-y-6">
                @foreach ($groupsByDevice as $deviceGroup)
                    @php($availableCount = collect($deviceGroup['items'])->filter(fn ($item) => strtolower((string) ($item['state'] ?? '')) !== 'unavailable')->count())
                    @php($totalCount = count($deviceGroup['items']))
                    @php($temperatureCandidate = collect($deviceGroup['items'])->first(function ($item) {
                        $domain = strtolower((string) ($item['domain'] ?? ''));
                        $unit = strtolower(trim((string) ($item['unit'] ?? '')));
                        $name = strtolower((string) ($item['friendly_name'] ?? ''));
                        $entityId = strtolower((string) ($item['entity_id'] ?? ''));
                        $deviceClass = strtolower((string) ($item['device_class'] ?? ''));
                        $state = (string) ($item['state'] ?? '');
                        $isBattery = str_contains($name, 'battery') || str_contains($entityId, 'battery') || $deviceClass === 'battery';
                        $looksTemp = $deviceClass === 'temperature'
                            || str_contains($name, 'temperatura')
                            || str_contains($name, 'temperature')
                            || str_contains($entityId, 'temperature')
                            || $unit === '°c'
                            || $unit === 'c'
                            || str_contains($unit, '°c');
                        return $domain === 'sensor' && ! $isBattery && $looksTemp && is_numeric($state);
                    }))
                    @php($humidityCandidate = collect($deviceGroup['items'])->first(function ($item) {
                        $domain = strtolower((string) ($item['domain'] ?? ''));
                        $unit = strtolower(trim((string) ($item['unit'] ?? '')));
                        $name = strtolower((string) ($item['friendly_name'] ?? ''));
                        $entityId = strtolower((string) ($item['entity_id'] ?? ''));
                        $deviceClass = strtolower((string) ($item['device_class'] ?? ''));
                        $state = (string) ($item['state'] ?? '');
                        $isBattery = str_contains($name, 'battery') || str_contains($entityId, 'battery') || $deviceClass === 'battery';
                        $looksHumidity = $deviceClass === 'humidity'
                            || str_contains($name, 'humidity')
                            || str_contains($name, 'umid')
                            || str_contains($entityId, 'humidity')
                            || str_contains($entityId, 'umid');
                        return $domain === 'sensor' && ! $isBattery && is_numeric($state) && ($looksHumidity || str_contains($unit, '%'));
                    }))
                    @php($envEndpoint = ($temperatureCandidate && $humidityCandidate) ? ($temperatureCandidate['entity_id'].'|'.$humidityCandidate['entity_id']) : null)
                    @php($existingEnvWidget = $envEndpoint ? $haEnvWidgets->get($envEndpoint) : null)
                    @php($adsBlockedTodayCandidate = collect($deviceGroup['items'])->first(function ($item) {
                        $domain = strtolower((string) ($item['domain'] ?? ''));
                        $unit = strtolower(trim((string) ($item['unit'] ?? '')));
                        $text = strtolower((string) (($item['friendly_name'] ?? '').' '.($item['entity_id'] ?? '')));
                        return $domain === 'sensor'
                            && $unit !== '%'
                            && (str_contains($text, 'ads_blocked_today') || str_contains($text, 'annunci bloccati oggi') || str_contains($text, 'ads blocked today'));
                    }))
                    @php($adsPercentTodayCandidate = collect($deviceGroup['items'])->first(function ($item) use ($adsBlockedTodayCandidate) {
                        $domain = strtolower((string) ($item['domain'] ?? ''));
                        $entityId = strtolower((string) ($item['entity_id'] ?? ''));
                        $unit = strtolower(trim((string) ($item['unit'] ?? '')));
                        $text = strtolower((string) (($item['friendly_name'] ?? '').' '.($item['entity_id'] ?? '')));
                        $blockedEntityId = strtolower((string) ($adsBlockedTodayCandidate['entity_id'] ?? ''));
                        $looksPercent = $unit === '%'
                            || str_contains($entityId, 'ads_percentage')
                            || str_contains($entityId, 'ads_percent')
                            || str_contains($entityId, 'percentage')
                            || str_contains($text, 'percentuale')
                            || str_contains($text, 'percentage');

                        return $domain === 'sensor'
                            && $looksPercent
                            && ($blockedEntityId === '' || $entityId !== $blockedEntityId);
                    }))
                    @php($queriesTodayCandidate = collect($deviceGroup['items'])->first(function ($item) {
                        $domain = strtolower((string) ($item['domain'] ?? ''));
                        $text = strtolower((string) (($item['friendly_name'] ?? '').' '.($item['entity_id'] ?? '')));
                        return $domain === 'sensor' && (str_contains($text, 'dns_queries_today') || str_contains($text, 'query dns oggi') || str_contains($text, 'queries today'));
                    }))
                    @php($queriesCachedCandidate = collect($deviceGroup['items'])->first(function ($item) {
                        $domain = strtolower((string) ($item['domain'] ?? ''));
                        $text = strtolower((string) (($item['friendly_name'] ?? '').' '.($item['entity_id'] ?? '')));
                        return $domain === 'sensor' && (str_contains($text, 'queries_cached') || str_contains($text, 'cache') || str_contains($text, 'memorizzate'));
                    }))
                    @php($domainsBlockedCandidate = collect($deviceGroup['items'])->first(function ($item) {
                        $domain = strtolower((string) ($item['domain'] ?? ''));
                        $text = strtolower((string) (($item['friendly_name'] ?? '').' '.($item['entity_id'] ?? '')));
                        return $domain === 'sensor' && (str_contains($text, 'domains_being_blocked') || str_contains($text, 'domains blocked') || str_contains($text, 'domini bloccati'));
                    }))
                    @php($piHoleEndpoint = ($adsBlockedTodayCandidate && $adsPercentTodayCandidate && $queriesTodayCandidate && $queriesCachedCandidate && $domainsBlockedCandidate) ? implode('|', [
                        $adsBlockedTodayCandidate['entity_id'],
                        $adsPercentTodayCandidate['entity_id'],
                        $queriesTodayCandidate['entity_id'],
                        $queriesCachedCandidate['entity_id'],
                        $domainsBlockedCandidate['entity_id'],
                    ]) : null)
                    @php($existingPiHoleWidget = $piHoleEndpoint ? $haPiHoleWidgets->get($piHoleEndpoint) : null)
                    @php($speedtestDownloadCandidate = collect($deviceGroup['items'])->first(function ($item) {
                        $domain = strtolower((string) ($item['domain'] ?? ''));
                        $text = strtolower((string) (($item['friendly_name'] ?? '').' '.($item['entity_id'] ?? '')));
                        return $domain === 'sensor'
                            && (str_contains($text, 'download') || str_contains($text, 'scarica'))
                            && ! str_contains($text, 'upload')
                            && ! str_contains($text, 'ping');
                    }))
                    @php($speedtestUploadCandidate = collect($deviceGroup['items'])->first(function ($item) use ($speedtestDownloadCandidate) {
                        $domain = strtolower((string) ($item['domain'] ?? ''));
                        $entityId = strtolower((string) ($item['entity_id'] ?? ''));
                        $downloadEntityId = strtolower((string) ($speedtestDownloadCandidate['entity_id'] ?? ''));
                        $text = strtolower((string) (($item['friendly_name'] ?? '').' '.($item['entity_id'] ?? '')));
                        return $domain === 'sensor'
                            && $entityId !== $downloadEntityId
                            && (str_contains($text, 'upload') || str_contains($text, 'carica'))
                            && ! str_contains($text, 'scarica')
                            && ! str_contains($text, 'ping');
                    }))
                    @php($speedtestPingCandidate = collect($deviceGroup['items'])->first(function ($item) use ($speedtestDownloadCandidate, $speedtestUploadCandidate) {
                        $domain = strtolower((string) ($item['domain'] ?? ''));
                        $entityId = strtolower((string) ($item['entity_id'] ?? ''));
                        $unit = strtolower(trim((string) ($item['unit'] ?? '')));
                        $downloadEntityId = strtolower((string) ($speedtestDownloadCandidate['entity_id'] ?? ''));
                        $uploadEntityId = strtolower((string) ($speedtestUploadCandidate['entity_id'] ?? ''));
                        $text = strtolower((string) (($item['friendly_name'] ?? '').' '.($item['entity_id'] ?? '')));
                        return $domain === 'sensor'
                            && $entityId !== $downloadEntityId
                            && $entityId !== $uploadEntityId
                            && (str_contains($text, 'ping') || $unit === 'ms');
                    }))
                    @php($speedtestEndpoint = ($speedtestDownloadCandidate && $speedtestUploadCandidate && $speedtestPingCandidate) ? implode('|', [
                        $speedtestDownloadCandidate['entity_id'],
                        $speedtestUploadCandidate['entity_id'],
                        $speedtestPingCandidate['entity_id'],
                    ]) : null)
                    @php($existingSpeedtestWidget = $speedtestEndpoint ? $haSpeedtestWidgets->get($speedtestEndpoint) : null)
                    @php($deviceFilterItems = $deviceGroup['items']->map(fn ($item) => [
                        'domain' => (string) ($item['domain'] ?? ''),
                        'state' => (string) ($item['state'] ?? ''),
                        'friendly_name' => (string) ($item['friendly_name'] ?? ''),
                        'entity_id' => (string) ($item['entity_id'] ?? ''),
                        'device_name' => (string) $deviceGroup['name'],
                    ])->values())
                    <section wire:key="ha-device-{{ md5((string) $deviceGroup['name']) }}" x-show="deviceVisible(@js($deviceFilterItems))" class="device-group">
                        <div class="mb-4 flex items-center justify-between gap-3 border-b border-white/10 pb-3">
                            <div>
                                <h3 class="text-main text-base font-semibold">{{ $deviceGroup['name'] }}</h3>
                                <span class="muted-text text-xs">
                                    {{ $availableCount }}/{{ $totalCount }} visibili
                                    <span x-show="hideUnavailable">· {{ $totalCount - $availableCount }} unavailable</span>
                                </span>
                            </div>
                            @if ($envEndpoint)
                                <button type="button"
                                        wire:click="toggleEnvWidgetPreset('{{ $temperatureCandidate['entity_id'] }}', '{{ $humidityCandidate['entity_id'] }}', 20)"
                                        class="btn-plus-toggle {{ ($existingEnvWidget && $existingEnvWidget->enabled) ? 'btn-plus-toggle-active' : '' }}"
                                        title="{{ ($existingEnvWidget && $existingEnvWidget->enabled) ? 'Disattiva widget clima' : 'Aggiungi widget clima' }}"
                                        aria-label="{{ ($existingEnvWidget && $existingEnvWidget->enabled) ? 'Disattiva widget clima' : 'Aggiungi widget clima' }}">
                                    {{ ($existingEnvWidget && $existingEnvWidget->enabled) ? '✓' : '+' }}
                                </button>
                            @endif
                            @if ($piHoleEndpoint)
                                <button type="button"
                                        wire:click="togglePiHoleWidgetPreset('{{ $adsBlockedTodayCandidate['entity_id'] }}', '{{ $adsPercentTodayCandidate['entity_id'] }}', '{{ $queriesTodayCandidate['entity_id'] }}', '{{ $queriesCachedCandidate['entity_id'] }}', '{{ $domainsBlockedCandidate['entity_id'] }}', 30)"
                                        class="btn-plus-toggle {{ ($existingPiHoleWidget && $existingPiHoleWidget->enabled) ? 'btn-plus-toggle-active' : '' }}"
                                        title="{{ ($existingPiHoleWidget && $existingPiHoleWidget->enabled) ? 'Disattiva widget Pi-hole' : 'Aggiungi widget Pi-hole' }}"
                                        aria-label="{{ ($existingPiHoleWidget && $existingPiHoleWidget->enabled) ? 'Disattiva widget Pi-hole' : 'Aggiungi widget Pi-hole' }}">
                                    {{ ($existingPiHoleWidget && $existingPiHoleWidget->enabled) ? '✓' : '+' }}
                                </button>
                            @endif
                            @if ($speedtestEndpoint)
                                <button type="button"
                                        wire:click="toggleSpeedtestWidgetPreset('{{ $speedtestDownloadCandidate['entity_id'] }}', '{{ $speedtestUploadCandidate['entity_id'] }}', '{{ $speedtestPingCandidate['entity_id'] }}', 60)"
                                        class="btn-plus-toggle {{ ($existingSpeedtestWidget && $existingSpeedtestWidget->enabled) ? 'btn-plus-toggle-active' : '' }}"
                                        title="{{ ($existingSpeedtestWidget && $existingSpeedtestWidget->enabled) ? 'Disattiva widget Speedtest' : 'Aggiungi widget Speedtest' }}"
                                        aria-label="{{ ($existingSpeedtestWidget && $existingSpeedtestWidget->enabled) ? 'Disattiva widget Speedtest' : 'Aggiungi widget Speedtest' }}">
                                    {{ ($existingSpeedtestWidget && $existingSpeedtestWidget->enabled) ? '✓' : '+' }}
                                </button>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($deviceGroup['items'] as $entity)
                                @php($domain = $entity['domain'])
                                @php($meta = $domainMeta[$domain] ?? ['label' => ucfirst($domain), 'chip' => strtoupper(substr($domain, 0, 3)), 'style' => 'border-slate-300 dark:border-slate-800 text-slate-700 dark:text-slate-300'])
                                @php($existing = $haWidgets->get($entity['entity_id']))
                                <article wire:key="ha-entity-{{ md5((string) $entity['entity_id']) }}"
                                         x-show="matches('{{ $domain }}', @js($entity['state'])) && matchesQuery(@js($entity['friendly_name']), @js($entity['entity_id']), @js($deviceGroup['name']))"
                                         class="entity-card {{ $meta['style'] }}">
                                    <div class="mb-3 grid grid-cols-[minmax(0,1fr)_auto] items-start gap-2">
                                        <div class="flex min-w-0 items-start gap-2">
                                            <span class="domain-chip">{{ $meta['chip'] }}</span>
                                            <h4 class="text-main text-sm font-semibold leading-snug break-words">{{ $entity['friendly_name'] }}</h4>
                                        </div>
                                        <span class="status-bubble status-bubble-online"
                                              title="Online - {{ $lastCheckedAt ?? '--:--:--' }}"
                                              aria-label="Online - {{ $lastCheckedAt ?? '--:--:--' }}"></span>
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

                                    <div class="mt-3 flex items-center justify-between gap-3">
                                        <span class="muted-text text-xs">{{ ($existing && $existing->enabled) ? 'In Base' : 'Aggiungi a Base' }}</span>
                                        <button type="button"
                                                wire:click="toggleWidgetPreset('{{ $entity['entity_id'] }}', 15)"
                                                class="btn-plus-toggle {{ ($existing && $existing->enabled) ? 'btn-plus-toggle-active' : '' }}"
                                                title="{{ ($existing && $existing->enabled) ? 'Rimuovi da Base' : 'Aggiungi a Base' }}"
                                                aria-label="{{ ($existing && $existing->enabled) ? 'Rimuovi da Base' : 'Aggiungi a Base' }}">
                                            {{ ($existing && $existing->enabled) ? '✓' : '+' }}
                                        </button>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        </section>
    @endif
</div>
