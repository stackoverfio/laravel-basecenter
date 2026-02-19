import './bootstrap';
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import Sortable from 'sortablejs';

window.widgetCard = function widgetCard(initial) {
    return {
        ...initial,
        isEditorMode: Boolean(initial.editorMode ?? false),
        enabled: initial.enabled ?? true,
        state: 'pending',
        stateLabel: 'Loading',
        statusClass: 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
        valueText: 'Caricamento dati...',
        valueClass: 'text-slate-700 dark:text-slate-300',
        cardClass: 'border-slate-300 dark:border-slate-800',
        domainChipText: 'GEN',
        domainChipClass: 'bg-slate-200 text-slate-900 dark:bg-slate-800 dark:text-slate-300',
        subText: '',
        showMetrics: false,
        metricLeftLabel: '',
        metricLeftValue: '',
        metricRightLabel: '',
        metricRightValue: '',
        showProgress: false,
        progressLabel: '',
        progressValue: 0,
        showPiHoleCombo: false,
        piHoleStats: [],
        showSpeedtestCombo: false,
        speedtestStats: [],
        canControl: false,
        canDim: false,
        canColor: false,
        controlPanelOpen: false,
        quickAction: 'toggle',
        quickActionLabel: 'Toggle',
        dimmerValue: 50,
        colorHex: '#ffffff',
        controlBusy: false,
        dimmerTimer: null,
        colorTimer: null,
        entityDomain: '',
        isSceneCard: false,
        isPiHole: false,
        piHoleLogoUrl: '/media/pihole.svg',
        displayTitle: initial.title ?? '',
        metaText: `Refresh ogni ${initial.refreshSeconds}s`,
        metaTitle: '',
        timer: null,

        init() {
            if (!this.enabled) {
                this.state = 'offline';
                this.stateLabel = 'Disabled';
                this.statusClass = 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300';
                this.valueText = 'Widget disabilitato';
                this.valueClass = 'text-slate-500 dark:text-slate-400';
                this.metaText = 'Abilitalo da Editor o Integrazione';
                return;
            }
            this.refreshWidget();
            this.timer = setInterval(() => this.refreshWidget(), this.refreshSeconds * 1000);
        },

        async refreshWidget() {
            try {
                const response = await fetch(`/api/widgets/${this.id}/data`, {
                    headers: { Accept: 'application/json' },
                });
                const data = await response.json();

                this.state = data.status ?? (response.ok ? 'ok' : 'error');
                this.stateLabel = this.state === 'ok' ? 'Online' : (this.state === 'pending' ? 'Pending' : 'Offline');
                this.statusClass = this.state === 'ok'
                    ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300'
                    : (this.state === 'pending'
                        ? 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300'
                        : 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300');
                this.valueClass = 'text-slate-700 dark:text-slate-300';
                this.cardClass = 'border-slate-300 dark:border-slate-800';
                this.domainChipText = this.type === 'ha_entity' ? 'HA' : 'API';
                this.domainChipClass = this.type === 'ha_entity'
                    ? 'bg-indigo-200 text-indigo-900 dark:bg-indigo-500/20 dark:text-indigo-300'
                    : 'bg-slate-200 text-slate-900 dark:bg-slate-800 dark:text-slate-300';
                this.subText = '';
                this.showMetrics = false;
                this.metricLeftLabel = '';
                this.metricLeftValue = '';
                this.metricRightLabel = '';
                this.metricRightValue = '';
                this.showProgress = false;
                this.progressLabel = '';
                this.progressValue = 0;
                this.canControl = false;
                this.canDim = false;
                this.canColor = false;
                this.showPiHoleCombo = false;
                this.piHoleStats = [];
                this.showSpeedtestCombo = false;
                this.speedtestStats = [];
                this.quickAction = 'toggle';
                this.quickActionLabel = 'Toggle';
                this.entityDomain = '';
                this.isSceneCard = false;
                this.isPiHole = false;
                this.displayTitle = this.title;
                this.metaTitle = '';

                if (this.state === 'ok') {
                    if (this.type === 'ha_entity' && data.value && typeof data.value === 'object') {
                        const entity = data.value;
                        const entityId = String(entity.entity_id ?? '');
                        const rawState = String(entity.state ?? 'unknown');
                        const unit = entity.unit_of_measurement ? ` ${entity.unit_of_measurement}` : '';
                        const domain = String(entity.domain ?? (entityId.includes('.') ? entityId.split('.')[0] : 'sensor'));
                        const attributes = entity.attributes ?? {};
                        const capabilities = entity.capabilities ?? {};
                        this.entityDomain = domain;
                        this.isSceneCard = domain === 'scene';
                        this.displayTitle = this.title;
                        const liveFriendlyName = String(entity.friendly_name ?? '').trim();
                        if (liveFriendlyName !== '') {
                            this.displayTitle = liveFriendlyName;
                        }
                        this.isPiHole = this.detectPiHole(entityId, liveFriendlyName, this.displayTitle);

                        if (this.isSceneCard) {
                            const friendly = String(entity.friendly_name ?? '');
                            const fallbackTitle = this.resolveSceneTitle(friendly, entityId);
                            this.displayTitle = liveFriendlyName !== '' ? liveFriendlyName : fallbackTitle;
                        }

                        const domainStyle = this.domainStyle(domain);
                        this.cardClass = domainStyle.cardClass;
                        this.valueClass = domainStyle.valueClass;
                        this.domainChipText = domainStyle.chipText;
                        this.domainChipClass = domainStyle.chipClass;
                        this.subText = this.buildSubText(domain, attributes);

                        this.valueText = this.formatHaValue(domain, rawState, unit, attributes, capabilities);
                        this.metaText = data.checked_at
                            ? new Date(data.checked_at).toLocaleTimeString()
                            : '--:--:--';
                        this.metaTitle = entityId;
                        this.statusClass = domainStyle.statusClass;
                        this.applyDomainLayout(domain, rawState, attributes, unit, capabilities);
                        this.applyControls(domain, attributes, capabilities);
                        this.applyQuickAction(domain, rawState);
                    } else if (this.type === 'ha_env_combo' && data.value && typeof data.value === 'object') {
                        const env = data.value;
                        const temperature = env.temperature ?? {};
                        const humidity = env.humidity ?? {};
                        const tempState = String(temperature.state ?? '-');
                        const tempUnit = String(temperature.unit_of_measurement ?? '°C');
                        const humState = String(humidity.state ?? '-');
                        const humUnit = String(humidity.unit_of_measurement ?? '%');
                        const tempName = String(temperature.friendly_name ?? '');
                        const humName = String(humidity.friendly_name ?? '');

                        const domainStyle = this.domainStyle('climate');
                        this.cardClass = domainStyle.cardClass;
                        this.valueClass = domainStyle.valueClass;
                        this.domainChipText = 'ENV';
                        this.domainChipClass = domainStyle.chipClass;
                        this.statusClass = domainStyle.statusClass;

                        this.valueText = `${tempState}${tempUnit ? ` ${tempUnit}` : ''} · ${humState}${humUnit ? ` ${humUnit}` : ''}`;
                        this.showMetrics = false;
                        this.metricLeftLabel = '';
                        this.metricLeftValue = '';
                        this.metricRightLabel = '';
                        this.metricRightValue = '';
                        this.subText = '';
                        this.canControl = false;
                        this.canDim = false;
                        this.canColor = false;
                        this.entityDomain = 'env_combo';
                        this.isSceneCard = false;
                        this.isPiHole = false;
                        this.showSpeedtestCombo = false;
                        this.speedtestStats = [];
                        this.displayTitle = this.resolveEnvComboTitle(tempName, humName, this.title);
                        this.controlPanelOpen = false;
                        this.metaText = data.checked_at ? new Date(data.checked_at).toLocaleTimeString() : '--:--:--';
                        this.metaTitle = `${temperature.entity_id ?? ''} | ${humidity.entity_id ?? ''}`.trim();
                    } else if (this.type === 'ha_pihole_combo' && data.value && typeof data.value === 'object') {
                        const pihole = data.value.metrics ?? {};
                        const adsBlocked = pihole.ads_blocked_today ?? {};
                        const adsPercent = pihole.ads_percent_today ?? {};
                        const queriesToday = pihole.queries_today ?? {};
                        const queriesCached = pihole.queries_cached ?? {};
                        const domainsBlocked = pihole.domains_blocked ?? {};

                        const domainStyle = this.domainStyle('sensor');
                        this.cardClass = domainStyle.cardClass;
                        this.valueClass = domainStyle.valueClass;
                        this.domainChipText = 'DNS';
                        this.domainChipClass = domainStyle.chipClass;
                        this.statusClass = domainStyle.statusClass;
                        this.isPiHole = true;
                        this.entityDomain = 'pihole_combo';
                        this.displayTitle = this.title;
                        this.subText = '';
                        this.canControl = false;
                        this.canDim = false;
                        this.canColor = false;
                        this.controlPanelOpen = false;
                        this.showPiHoleCombo = true;
                        this.showSpeedtestCombo = false;
                        this.speedtestStats = [];
                        this.piHoleStats = [
                            { key: 'ads_blocked_today', label: 'Annunci bloccati oggi', value: this.formatMetric(adsBlocked) },
                            { key: 'ads_percent_today', label: 'Percentuale bloccata oggi', value: this.formatMetric(adsPercent) },
                            { key: 'queries_today', label: 'Queries oggi', value: this.formatMetric(queriesToday) },
                            { key: 'queries_cached', label: 'Queries in cache', value: this.formatMetric(queriesCached) },
                            { key: 'domains_blocked', label: 'Domini bloccati', value: this.formatMetric(domainsBlocked) },
                        ];
                        this.valueText = this.piHoleStats[0]?.value ?? '-';
                        this.metaText = data.checked_at ? new Date(data.checked_at).toLocaleTimeString() : '--:--:--';
                        this.metaTitle = this.piHoleStats.map((item) => item.key).join(' | ');
                    } else if (this.type === 'ha_speedtest_combo' && data.value && typeof data.value === 'object') {
                        const speedtest = data.value.metrics ?? {};
                        const download = speedtest.download ?? {};
                        const upload = speedtest.upload ?? {};
                        const ping = speedtest.ping ?? {};

                        const domainStyle = this.domainStyle('sensor');
                        this.cardClass = domainStyle.cardClass;
                        this.valueClass = domainStyle.valueClass;
                        this.domainChipText = 'SPD';
                        this.domainChipClass = domainStyle.chipClass;
                        this.statusClass = domainStyle.statusClass;
                        this.isPiHole = false;
                        this.entityDomain = 'speedtest_combo';
                        this.displayTitle = this.title;
                        this.subText = '';
                        this.canControl = false;
                        this.canDim = false;
                        this.canColor = false;
                        this.controlPanelOpen = false;
                        this.showPiHoleCombo = false;
                        this.piHoleStats = [];
                        this.showSpeedtestCombo = true;
                        this.speedtestStats = [
                            { key: 'download', icon: 'down', label: 'Download', value: this.formatMetric(download) },
                            { key: 'upload', icon: 'up', label: 'Upload', value: this.formatMetric(upload) },
                            { key: 'ping', icon: 'ping', label: 'Ping', value: this.formatMetric(ping) },
                        ];
                        this.valueText = this.speedtestStats[0]?.value ?? '-';
                        this.metaText = data.checked_at ? new Date(data.checked_at).toLocaleTimeString() : '--:--:--';
                        this.metaTitle = this.speedtestStats.map((item) => item.key).join(' | ');
                    } else {
                        this.valueText = typeof data.value === 'object'
                            ? JSON.stringify(data.value)
                            : String(data.value ?? 'OK');
                        this.subText = '';
                        this.entityDomain = '';
                        this.isSceneCard = false;
                        this.isPiHole = false;
                        this.showPiHoleCombo = false;
                        this.piHoleStats = [];
                        this.showSpeedtestCombo = false;
                        this.speedtestStats = [];
                        this.displayTitle = this.title;
                        this.metaText = data.checked_at ? new Date(data.checked_at).toLocaleTimeString() : 'Disponibile';
                        this.metaTitle = '';
                    }
                } else {
                    this.valueText = data.message ?? 'Errore';
                    this.subText = '';
                    this.entityDomain = '';
                    this.isSceneCard = false;
                    this.isPiHole = false;
                    this.showPiHoleCombo = false;
                    this.piHoleStats = [];
                    this.showSpeedtestCombo = false;
                    this.speedtestStats = [];
                    this.displayTitle = this.title;
                    this.metaText = data.error ?? `Refresh ogni ${this.refreshSeconds}s`;
                    this.metaTitle = '';
                }
            } catch (error) {
                this.state = 'error';
                this.stateLabel = 'Offline';
                this.statusClass = 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300';
                this.valueText = 'Errore di rete';
                this.valueClass = 'text-rose-700 dark:text-rose-300';
                this.cardClass = 'border-rose-300 dark:border-rose-700/40';
                this.domainChipText = 'ERR';
                this.domainChipClass = 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300';
                this.subText = '';
                this.entityDomain = '';
                this.isSceneCard = false;
                this.isPiHole = false;
                this.showPiHoleCombo = false;
                this.piHoleStats = [];
                this.showSpeedtestCombo = false;
                this.speedtestStats = [];
                this.displayTitle = this.title;
                this.metaText = error.message;
            }
        },

        formatMetric(metric) {
            const state = String(metric?.state ?? '-');
            const unit = String(metric?.unit_of_measurement ?? '').trim();
            return unit !== '' ? `${state} ${unit}` : state;
        },

        detectPiHole(entityId, friendlyName, displayTitle) {
            const text = `${entityId || ''} ${friendlyName || ''} ${displayTitle || ''}`.toLowerCase();
            return text.includes('pi-hole') || text.includes('pihole');
        },

        resolveSceneTitle(friendlyName, entityId) {
            const friendly = String(friendlyName || '').trim();
            const id = String(entityId || '').trim();
            if (friendly && friendly.toLowerCase() !== id.toLowerCase()) {
                return friendly;
            }

            const suffix = id.includes('.') ? id.split('.').slice(1).join('.') : id;
            return suffix
                .replace(/[._-]+/g, ' ')
                .replace(/\s+/g, ' ')
                .trim()
                .replace(/\b\w/g, (char) => char.toUpperCase());
        },

        resolveEnvComboTitle(tempFriendlyName, humFriendlyName, fallbackTitle) {
            const clean = (value) => String(value || '')
                .toLowerCase()
                .replace(/\b(temperature|temperatura|humidity|umidita|umidità|temp|humid)\b/g, '')
                .replace(/[._-]+/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();
            const toTitle = (value) => String(value || '')
                .replace(/\s+/g, ' ')
                .trim()
                .replace(/\b\w/g, (char) => char.toUpperCase());

            const a = clean(tempFriendlyName);
            const b = clean(humFriendlyName);

            if (a && b && (a === b || a.includes(b) || b.includes(a))) {
                return toTitle(a.length >= b.length ? a : b);
            }
            if (a && !b) {
                return toTitle(a);
            }
            if (b && !a) {
                return toTitle(b);
            }
            if (a && b) {
                return toTitle(`${a} / ${b}`);
            }

            return String(fallbackTitle || 'Ambiente');
        },

        applyControls(domain, attributes, capabilities) {
            if (this.isEditorMode) {
                this.canControl = false;
                this.canDim = false;
                this.canColor = false;
                this.controlPanelOpen = false;
                return;
            }

            if (domain === 'switch') {
                this.canControl = Boolean(capabilities.controllable ?? true);
                this.canDim = false;
                this.canColor = false;
                return;
            }

            if (domain === 'scene') {
                this.canControl = Boolean(capabilities.controllable ?? true);
                this.canDim = false;
                this.canColor = false;
                this.controlPanelOpen = false;
                return;
            }

            if (domain === 'light') {
                this.canControl = Boolean(capabilities.controllable ?? true);
                this.canDim = Boolean(capabilities.supports_dimmer ?? false);
                this.canColor = Boolean(capabilities.supports_color ?? false);

                const brightness = Number(attributes.brightness);
                if (this.canDim && Number.isFinite(brightness)) {
                    this.dimmerValue = Math.max(0, Math.min(100, Math.round((brightness / 255) * 100)));
                }

                if (this.canColor && Array.isArray(attributes.rgb_color) && attributes.rgb_color.length === 3) {
                    this.colorHex = this.rgbToHex(attributes.rgb_color[0], attributes.rgb_color[1], attributes.rgb_color[2]);
                }
                return;
            }

            this.canControl = false;
            this.canDim = false;
            this.canColor = false;
            this.controlPanelOpen = false;
        },

        applyQuickAction(domain, rawState) {
            if (domain === 'scene' && this.canControl) {
                this.quickAction = 'turn_on';
                this.quickActionLabel = 'Esegui';
                return;
            }

            if ((domain !== 'switch' && domain !== 'light') || !this.canControl) {
                this.quickAction = 'toggle';
                this.quickActionLabel = 'Toggle';
                return;
            }

            const normalized = String(rawState).toLowerCase();
            if (normalized === 'on') {
                this.quickAction = 'turn_off';
                this.quickActionLabel = 'Spegni';
                return;
            }

            if (normalized === 'off') {
                this.quickAction = 'turn_on';
                this.quickActionLabel = 'Accendi';
                return;
            }

            this.quickAction = 'toggle';
            this.quickActionLabel = 'Toggle';
        },

        applyDomainLayout(domain, rawState, attributes, unit, capabilities) {
            if (domain === 'light') {
                const brightness = Number(attributes.brightness);
                if (Boolean(capabilities.supports_dimmer) && Number.isFinite(brightness)) {
                    this.showProgress = true;
                    this.progressLabel = 'Luminosita';
                    this.progressValue = Math.max(0, Math.min(100, Math.round((brightness / 255) * 100)));
                }

                const deviceClass = attributes.device_class ? `Classe: ${attributes.device_class}` : '';
                this.subText = deviceClass;
                return;
            }

            if (domain === 'climate') {
                const currTemp = attributes.current_temperature ?? null;
                const targetTemp = attributes.temperature ?? null;
                const humidity = attributes.current_humidity ?? attributes.humidity ?? null;

                if (currTemp !== null || targetTemp !== null || humidity !== null) {
                    this.showMetrics = true;
                    this.metricLeftLabel = 'Temperatura';
                    this.metricLeftValue = currTemp !== null ? `${currTemp}${unit || ' °C'}` : '-';
                    this.metricRightLabel = 'Target / Umidita';
                    const right = [];
                    if (targetTemp !== null) right.push(`${targetTemp}${unit || ' °C'}`);
                    if (humidity !== null) right.push(`${humidity}%`);
                    this.metricRightValue = right.length > 0 ? right.join(' | ') : '-';
                }
                return;
            }

            if (domain === 'sensor') {
                const battery = attributes.battery_level;
                if (battery !== undefined && battery !== null) {
                    this.showMetrics = true;
                    this.metricLeftLabel = 'Batteria';
                    this.metricLeftValue = `${battery}%`;
                    this.metricRightLabel = 'Stato';
                    this.metricRightValue = rawState + (unit || '');
                }
                return;
            }
        },

        formatHaState(domain, state) {
            const normalized = state.toLowerCase();

            if (domain === 'person' || domain === 'device_tracker') {
                return normalized === 'home' ? 'In casa' : (normalized === 'not_home' ? 'Fuori casa' : state);
            }

            if (domain === 'binary_sensor' || domain === 'switch' || domain === 'light') {
                return normalized === 'on' ? 'Attivo' : (normalized === 'off' ? 'Disattivo' : state);
            }

            if (domain === 'scene') {
                return normalized === 'unavailable' ? 'Unavailable' : 'Pronta';
            }

            return state;
        },

        formatHaValue(domain, rawState, unit, attributes, capabilities) {
            const normalized = rawState.toLowerCase();

            if (domain === 'light') {
                const brightness = Number(attributes.brightness);
                const percent = Number.isFinite(brightness) ? Math.round((brightness / 255) * 100) : null;
                const base = normalized === 'on' ? 'Accesa' : (normalized === 'off' ? 'Spenta' : rawState);
                return percent !== null && normalized === 'on' && Boolean(capabilities.supports_dimmer) ? `${base} ${percent}%` : base;
            }

            if (domain === 'climate') {
                const temp = attributes.current_temperature ?? attributes.temperature;
                if (temp !== undefined && temp !== null && temp !== '') {
                    return `${temp}${unit || ' °C'}`;
                }
            }

            if (domain === 'person' || domain === 'device_tracker' || domain === 'binary_sensor' || domain === 'switch') {
                return this.formatHaState(domain, rawState);
            }

            if (domain === 'scene') {
                return this.formatHaState(domain, rawState);
            }

            return `${rawState}${unit}`;
        },

        buildSubText(domain, attributes) {
            if (domain === 'climate') {
                const action = attributes.hvac_action ? `Azione: ${attributes.hvac_action}` : null;
                const humidity = attributes.current_humidity ?? attributes.humidity;
                const humText = humidity !== undefined && humidity !== null && humidity !== '' ? `Umidita: ${humidity}%` : null;
                return [action, humText].filter(Boolean).join(' | ');
            }

            if (domain === 'sensor' && attributes.battery_level !== undefined && attributes.battery_level !== null) {
                return `Batteria: ${attributes.battery_level}%`;
            }

            return '';
        },

        async sendAction(action, value = null) {
            if (this.isEditorMode) {
                return;
            }

            if (this.controlBusy) {
                return;
            }

            this.controlBusy = true;
            try {
                const response = await fetch(`/api/widgets/${this.id}/action`, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ action, value }),
                });
                const data = await response.json();

                if (!response.ok || data.status !== 'ok') {
                    this.metaText = data.message ?? 'Comando non riuscito';
                } else {
                    this.metaText = 'Comando inviato';
                    await this.refreshWidget();
                }
            } catch (error) {
                this.metaText = `Errore comando: ${error.message}`;
            } finally {
                this.controlBusy = false;
            }
        },

        async sendColor() {
            const rgb = this.hexToRgb(this.colorHex);
            if (!rgb) {
                this.metaText = 'Colore non valido';
                return;
            }
            await this.sendAction('set_color', rgb);
        },

        queueDimmerUpdate() {
            if (!this.canDim) {
                return;
            }

            const next = Number(this.dimmerValue);
            if (!Number.isFinite(next)) {
                return;
            }

            this.metaText = `Luminosita: ${next}%`;
            clearTimeout(this.dimmerTimer);
            this.dimmerTimer = setTimeout(() => {
                this.sendAction('set_brightness', next);
            }, 280);
        },

        queueColorUpdate() {
            if (!this.canColor) {
                return;
            }

            this.metaText = `Colore: ${this.colorHex}`;
            clearTimeout(this.colorTimer);
            this.colorTimer = setTimeout(() => {
                this.sendColor();
            }, 280);
        },


        rgbToHex(r, g, b) {
            const toHex = (n) => Number(Math.max(0, Math.min(255, n))).toString(16).padStart(2, '0');
            return `#${toHex(r)}${toHex(g)}${toHex(b)}`;
        },

        hexToRgb(hex) {
            const value = String(hex).replace('#', '').trim();
            if (!/^[0-9a-fA-F]{6}$/.test(value)) {
                return null;
            }

            return [
                parseInt(value.slice(0, 2), 16),
                parseInt(value.slice(2, 4), 16),
                parseInt(value.slice(4, 6), 16),
            ];
        },

        domainStyle(domain) {
            const styles = {
                person: {
                    cardClass: 'border-indigo-300 dark:border-indigo-700/50',
                    valueClass: 'text-indigo-700 dark:text-indigo-300',
                    statusClass: 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300',
                    chipText: 'PER',
                    chipClass: 'bg-indigo-200 text-indigo-900 dark:bg-indigo-500/20 dark:text-indigo-300',
                },
                device_tracker: {
                    cardClass: 'border-indigo-300 dark:border-indigo-700/50',
                    valueClass: 'text-indigo-700 dark:text-indigo-300',
                    statusClass: 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300',
                    chipText: 'TRK',
                    chipClass: 'bg-indigo-200 text-indigo-900 dark:bg-indigo-500/20 dark:text-indigo-300',
                },
                sensor: {
                    cardClass: 'border-emerald-300 dark:border-emerald-700/50',
                    valueClass: 'text-emerald-700 dark:text-emerald-300',
                    statusClass: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
                    chipText: 'SNS',
                    chipClass: 'bg-emerald-200 text-emerald-900 dark:bg-emerald-500/20 dark:text-emerald-300',
                },
                binary_sensor: {
                    cardClass: 'border-amber-300 dark:border-amber-700/50',
                    valueClass: 'text-amber-700 dark:text-amber-300',
                    statusClass: 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
                    chipText: 'BIN',
                    chipClass: 'bg-amber-200 text-amber-900 dark:bg-amber-500/20 dark:text-amber-300',
                },
                switch: {
                    cardClass: 'border-sky-300 dark:border-sky-700/50',
                    valueClass: 'text-sky-700 dark:text-sky-300',
                    statusClass: 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300',
                    chipText: 'SW',
                    chipClass: 'bg-sky-200 text-sky-900 dark:bg-sky-500/20 dark:text-sky-300',
                },
                light: {
                    cardClass: 'border-yellow-300 dark:border-yellow-700/50',
                    valueClass: 'text-yellow-700 dark:text-yellow-300',
                    statusClass: 'bg-yellow-100 text-yellow-700 dark:bg-yellow-500/20 dark:text-yellow-300',
                    chipText: 'LGT',
                    chipClass: 'bg-yellow-200 text-yellow-900 dark:bg-yellow-500/20 dark:text-yellow-300',
                },
                climate: {
                    cardClass: 'border-cyan-300 dark:border-cyan-700/50',
                    valueClass: 'text-cyan-700 dark:text-cyan-300',
                    statusClass: 'bg-cyan-100 text-cyan-700 dark:bg-cyan-500/20 dark:text-cyan-300',
                    chipText: 'CLM',
                    chipClass: 'bg-cyan-200 text-cyan-900 dark:bg-cyan-500/20 dark:text-cyan-300',
                },
                scene: {
                    cardClass: 'border-fuchsia-300 dark:border-fuchsia-700/50',
                    valueClass: 'text-fuchsia-700 dark:text-fuchsia-300',
                    statusClass: 'bg-fuchsia-100 text-fuchsia-700 dark:bg-fuchsia-500/20 dark:text-fuchsia-300',
                    chipText: 'SCN',
                    chipClass: 'bg-fuchsia-200 text-fuchsia-900 dark:bg-fuchsia-500/20 dark:text-fuchsia-300',
                },
            };

            return styles[domain] ?? {
                cardClass: 'border-slate-300 dark:border-slate-800',
                valueClass: 'text-slate-700 dark:text-slate-300',
                statusClass: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
                chipText: 'HA',
                chipClass: 'bg-slate-200 text-slate-900 dark:bg-slate-800 dark:text-slate-300',
            };
        },
    };
};

const updateStickyState = () => {
    document.querySelectorAll('.glass-header.sticky, .toolbar-sticky').forEach((el) => {
        const computedTop = parseFloat(window.getComputedStyle(el).top || '0');
        const rect = el.getBoundingClientRect();
        const isStuck = window.scrollY > 0 && rect.top <= computedTop + 1;
        el.classList.toggle('is-stuck', isStuck);

        // Force sticky backdrop styles inline for browsers that ignore class-only updates.
        if (el.classList.contains('toolbar-sticky')) {
            if (isStuck) {
                el.style.backdropFilter = 'saturate(150%) blur(40px)';
                el.style.webkitBackdropFilter = 'saturate(150%) blur(40px)';
                el.style.backgroundColor = document.documentElement.classList.contains('dark')
                    ? 'rgba(3, 6, 14, 0.88)'
                    : 'rgba(255, 255, 255, 0.96)';
            } else {
                el.style.backdropFilter = '';
                el.style.webkitBackdropFilter = '';
                el.style.backgroundColor = '';
            }
        }
    });
};

const sortableInstances = new WeakMap();

const getWireFromElement = (el) => {
    const root = el.closest('[wire\\:id]');
    if (!root) {
        return null;
    }
    const id = root.getAttribute('wire:id');
    if (!id) {
        return null;
    }
    return Livewire.find(id);
};

const initSortableBoards = () => {
    document.querySelectorAll('[data-dnd-list]').forEach((list) => {
        if (sortableInstances.has(list)) {
            return;
        }

        const kind = list.dataset.dndList;
        const methodName = kind === 'shortcuts' ? 'reorderShortcuts' : 'reorderWidgets';

        const sortable = Sortable.create(list, {
            draggable: '.dnd-sort-item[data-id]',
            animation: 180,
            easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)',
            ghostClass: 'dnd-sortable-ghost',
            chosenClass: 'dnd-sortable-chosen',
            dragClass: 'dnd-dragging',
            forceFallback: true,
            fallbackOnBody: true,
            swapThreshold: 0.68,
            delayOnTouchOnly: true,
            delay: 150,
            touchStartThreshold: 8,
            filter: 'button:not(.dnd-drag-surface), a, input, select, textarea, [data-no-drag]',
            preventOnFilter: false,
            onStart: () => {
                list.querySelectorAll('.dnd-drop-target').forEach((node) => node.classList.remove('dnd-drop-target'));
            },
            onMove: (evt) => {
                list.querySelectorAll('.dnd-drop-target').forEach((node) => node.classList.remove('dnd-drop-target'));
                if (evt.related && evt.related.matches('.dnd-sort-item[data-id]')) {
                    evt.related.classList.add('dnd-drop-target');
                }
                return true;
            },
            onEnd: () => {
                list.querySelectorAll('.dnd-drop-target').forEach((node) => node.classList.remove('dnd-drop-target'));
                const wire = getWireFromElement(list);
                if (!wire || typeof wire[methodName] !== 'function') {
                    return;
                }
                const ids = Array.from(list.querySelectorAll('.dnd-sort-item[data-id]'))
                    .map((node) => parseInt(node.dataset.id, 10))
                    .filter((id) => Number.isFinite(id));
                if (ids.length > 0) {
                    wire[methodName](ids);
                }
            },
        });

        sortableInstances.set(list, sortable);
    });
};

window.addEventListener('scroll', updateStickyState, { passive: true });
window.addEventListener('resize', updateStickyState);
document.addEventListener('DOMContentLoaded', () => {
    requestAnimationFrame(updateStickyState);
    requestAnimationFrame(initSortableBoards);
});
document.addEventListener('livewire:navigated', () => {
    requestAnimationFrame(updateStickyState);
    requestAnimationFrame(initSortableBoards);
});
document.addEventListener('livewire:initialized', () => {
    requestAnimationFrame(updateStickyState);
    requestAnimationFrame(initSortableBoards);
});

window.dndBoard = {
    pointerSession: null,

    start(el, event, id) {
        el.classList.add('dnd-dragging');
        el.dataset.dragMoved = '0';
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(id));

        const ghost = el.cloneNode(true);
        ghost.classList.add('dnd-ghost');
        ghost.style.width = `${el.offsetWidth}px`;
        ghost.style.position = 'fixed';
        ghost.style.top = '-1000px';
        ghost.style.left = '-1000px';
        document.body.appendChild(ghost);
        event.dataTransfer.setDragImage(ghost, Math.min(42, Math.round(el.offsetWidth / 4)), 24);
        el._dragGhost = ghost;
    },

    end(el) {
        el.classList.remove('dnd-dragging');
        if (el._dragGhost) {
            el._dragGhost.remove();
            el._dragGhost = null;
        }
        document.querySelectorAll('.dnd-drop-target').forEach((node) => node.classList.remove('dnd-drop-target'));
        document.querySelectorAll('.dnd-insert-before, .dnd-insert-after').forEach((node) => {
            node.classList.remove('dnd-insert-before', 'dnd-insert-after');
        });
        if (el.parentElement) {
            el.parentElement._dndLastTargetId = null;
            el.parentElement._dndLastInsertAfter = null;
            el.parentElement._dndRafLocked = false;
        }
    },

    over(el, event) {
        if (el.classList.contains('dnd-dragging')) {
            return;
        }

        if (event?.dataTransfer) {
            event.dataTransfer.dropEffect = 'move';
        }

        el.classList.add('dnd-drop-target');
        const list = el.parentElement;
        const dragging = list?.querySelector('.dnd-dragging');
        if (!list || !dragging || dragging === el) {
            return;
        }

        if (list._dndRafLocked) {
            return;
        }
        list._dndRafLocked = true;
        requestAnimationFrame(() => {
            list._dndRafLocked = false;
        });

        list.querySelectorAll('.dnd-insert-before, .dnd-insert-after').forEach((node) => {
            node.classList.remove('dnd-insert-before', 'dnd-insert-after');
        });

        const before = this.capturePositions(list);
        const rect = el.getBoundingClientRect();
        const centerX = rect.left + (rect.width / 2);
        const centerY = rect.top + (rect.height / 2);
        const dx = Math.abs(event.clientX - centerX);
        const dy = Math.abs(event.clientY - centerY);
        const axisX = dx > dy;
        const offset = axisX ? (event.clientX - centerX) : (event.clientY - centerY);
        const deadZone = axisX ? Math.max(18, rect.width * 0.08) : Math.max(14, rect.height * 0.12);
        const targetId = String(el.dataset.id ?? '');
        const lastTargetId = String(list._dndLastTargetId ?? '');
        const hasStableDecision = targetId !== '' && targetId === lastTargetId && typeof list._dndLastInsertAfter === 'boolean';
        const insertAfter = Math.abs(offset) <= deadZone && hasStableDecision
            ? list._dndLastInsertAfter
            : (offset > 0);
        list._dndLastTargetId = targetId;
        list._dndLastInsertAfter = insertAfter;
        el.classList.add(insertAfter ? 'dnd-insert-after' : 'dnd-insert-before');
        const targetNode = insertAfter ? el.nextElementSibling : el;

        if (targetNode !== dragging) {
            list.insertBefore(dragging, targetNode);
            dragging.dataset.dragMoved = '1';
            this.animateReorder(list, before);
        }
    },

    leave(el) {
        el.classList.remove('dnd-drop-target');
        el.classList.remove('dnd-insert-before', 'dnd-insert-after');
    },

    drop(el, wire, methodName) {
        el.classList.remove('dnd-drop-target');
        el.classList.remove('dnd-insert-before', 'dnd-insert-after');
        const list = el.closest('[data-dnd-list]');
        if (!list) {
            return;
        }
        list._dndLastTargetId = null;
        list._dndLastInsertAfter = null;
        list._dndRafLocked = false;

        const ids = Array.from(list.querySelectorAll('.dnd-sort-item[data-id]'))
            .filter((node) => !node.classList.contains('editor-add-card'))
            .map((node) => parseInt(node.dataset.id, 10))
            .filter((id) => Number.isFinite(id));

        if (ids.length > 0 && typeof wire?.[methodName] === 'function') {
            wire[methodName](ids);
        }
    },

    pointerStart(el, event) {
        if (event.pointerType === 'mouse') {
            return;
        }
        if (!event.isPrimary) {
            return;
        }
        const handle = event.target instanceof Element ? event.target.closest('[data-dnd-handle]') : null;
        if (!handle) {
            return;
        }

        const list = el.closest('[data-dnd-list]');
        if (!list) {
            return;
        }

        this.pointerSession = {
            pointerId: event.pointerId,
            el,
            list,
            startX: event.clientX,
            startY: event.clientY,
            active: false,
            moved: false,
            holdTimer: setTimeout(() => {
                if (!this.pointerSession || this.pointerSession.el !== el) {
                    return;
                }
                this.pointerSession.active = true;
                el.classList.add('dnd-dragging');
                el.dataset.dragMoved = '0';

                const ghost = el.cloneNode(true);
                ghost.classList.add('dnd-ghost', 'dnd-touch-ghost');
                ghost.style.width = `${el.offsetWidth}px`;
                ghost.style.position = 'fixed';
                ghost.style.left = '0px';
                ghost.style.top = '0px';
                ghost.style.pointerEvents = 'none';
                ghost.style.zIndex = '9999';
                document.body.appendChild(ghost);
                this.pointerSession.ghost = ghost;

                try {
                    el.setPointerCapture(event.pointerId);
                } catch (_) {
                    // no-op
                }
                this.pointerMove(el, event);
            }, 170),
        };
    },

    pointerMove(el, event) {
        const s = this.pointerSession;
        if (!s || s.el !== el || s.pointerId !== event.pointerId) {
            return;
        }

        const dx = Math.abs(event.clientX - s.startX);
        const dy = Math.abs(event.clientY - s.startY);
        if (!s.active) {
            if (dx > 10 || dy > 10) {
                clearTimeout(s.holdTimer);
                this.pointerSession = null;
            }
            return;
        }

        event.preventDefault();
        s.moved = true;
        if (s.ghost) {
            s.ghost.style.transform = `translate(${event.clientX + 8}px, ${event.clientY + 10}px)`;
        }

        const target = document.elementFromPoint(event.clientX, event.clientY)?.closest('.dnd-sort-item[data-id]');
        if (!target || target === s.el || target.closest('[data-dnd-list]') !== s.list) {
            return;
        }

        this.over(target, event);
    },

    pointerEnd(el, event, wire, methodName) {
        const s = this.pointerSession;
        if (!s || s.el !== el || s.pointerId !== event.pointerId) {
            return;
        }

        clearTimeout(s.holdTimer);
        if (!s.active) {
            this.pointerSession = null;
            return;
        }

        event.preventDefault();
        if (s.ghost) {
            s.ghost.remove();
        }
        el.classList.remove('dnd-dragging');
        if (s.moved) {
            el.dataset.dragMoved = '1';
        }

        this.drop(el, wire, methodName);
        this.end(el);
        this.pointerSession = null;
    },

    pointerCancel(el, event) {
        const s = this.pointerSession;
        if (!s || s.el !== el || s.pointerId !== event.pointerId) {
            return;
        }
        clearTimeout(s.holdTimer);
        if (s.ghost) {
            s.ghost.remove();
        }
        this.end(el);
        this.pointerSession = null;
    },

    capturePositions(list) {
        const positions = new Map();
        list.querySelectorAll('.dnd-sort-item[data-id]').forEach((node) => {
            positions.set(node.dataset.id, node.getBoundingClientRect());
        });
        return positions;
    },

    animateReorder(list, beforePositions) {
        list.querySelectorAll('.dnd-sort-item[data-id]').forEach((node) => {
            const key = node.dataset.id;
            const before = beforePositions.get(key);
            if (!before) {
                return;
            }

            const after = node.getBoundingClientRect();
            const deltaX = before.left - after.left;
            const deltaY = before.top - after.top;
            if (deltaX === 0 && deltaY === 0) {
                return;
            }

            node.style.transition = 'none';
            node.style.transform = `translate(${deltaX}px, ${deltaY}px)`;
            requestAnimationFrame(() => {
                node.style.transition = 'transform 180ms cubic-bezier(0.2, 0.8, 0.2, 1)';
                node.style.transform = '';
            });
        });
    },
};

window.Alpine = Alpine;
window.Livewire = Livewire;
Livewire.start();
