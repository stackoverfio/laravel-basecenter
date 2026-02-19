@php
    $colorStyles = [
        'slate' => ['icon' => 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-200', 'card' => 'border-slate-300 dark:border-slate-800'],
        'sky' => ['icon' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300', 'card' => 'border-sky-300 dark:border-sky-700/50'],
        'blue' => ['icon' => 'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300', 'card' => 'border-blue-300 dark:border-blue-700/50'],
        'teal' => ['icon' => 'bg-teal-100 text-teal-700 dark:bg-teal-500/20 dark:text-teal-300', 'card' => 'border-teal-300 dark:border-teal-700/50'],
        'emerald' => ['icon' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300', 'card' => 'border-emerald-300 dark:border-emerald-700/50'],
        'lime' => ['icon' => 'bg-lime-100 text-lime-700 dark:bg-lime-500/20 dark:text-lime-300', 'card' => 'border-lime-300 dark:border-lime-700/50'],
        'amber' => ['icon' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300', 'card' => 'border-amber-300 dark:border-amber-700/50'],
        'orange' => ['icon' => 'bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300', 'card' => 'border-orange-300 dark:border-orange-700/50'],
        'rose' => ['icon' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300', 'card' => 'border-rose-300 dark:border-rose-700/50'],
        'violet' => ['icon' => 'bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-300', 'card' => 'border-violet-300 dark:border-violet-700/50'],
        'cyan' => ['icon' => 'bg-cyan-100 text-cyan-700 dark:bg-cyan-500/20 dark:text-cyan-300', 'card' => 'border-cyan-300 dark:border-cyan-700/50'],
        'fuchsia' => ['icon' => 'bg-fuchsia-100 text-fuchsia-700 dark:bg-fuchsia-500/20 dark:text-fuchsia-300', 'card' => 'border-fuchsia-300 dark:border-fuchsia-700/50'],
    ];

@endphp

<div class="section-stack" x-data="{ openModal: @entangle('showModal').live }">

    @if ($mode === 'dashboard')
        <section>
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-base font-semibold text-main">Shortcuts</h2>
                <p class="muted-text text-xs">Apertura in nuova tab</p>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                @forelse ($enabledShortcuts as $shortcut)
                    @php
                        $style = $colorStyles[$shortcut->color ?? 'slate'] ?? $colorStyles['slate'];
                    @endphp
                    <a href="{{ $shortcut->url }}" target="_blank" rel="noopener noreferrer" class="glass-panel group transition hover:-translate-y-0.5 hover:bg-white/[0.06] {{ $style['card'] }}">
                        <div class="mb-2 inline-flex h-9 w-9 items-center justify-center rounded-lg {{ $style['icon'] }}">
                            <x-shortcut-icon :name="$shortcut->icon" class="h-5 w-5" />
                        </div>
                        <p class="truncate text-sm font-medium text-main">{{ $shortcut->title }}</p>
                        <p class="muted-text mt-1 truncate text-xs">{{ parse_url($shortcut->url, PHP_URL_HOST) }}</p>
                    </a>
                @empty
                    <p class="muted-text col-span-full rounded-xl border border-dashed border-white/20 px-4 py-6 text-sm">Nessuno shortcut configurato.</p>
                @endforelse
            </div>
        </section>

        <section x-data="{ activeTab: @js('all'), matches(type) { return this.activeTab === 'all' || (this.activeTab === 'ha_entity' ? ['ha_entity', 'ha_env_combo', 'ha_pihole_combo', 'ha_speedtest_combo'].includes(type) : this.activeTab === type); } }">
            @php
                $haWidgetCount = $enabledWidgets->whereIn('type', ['ha_entity', 'ha_env_combo', 'ha_pihole_combo', 'ha_speedtest_combo'])->count();
                $jsonWidgetCount = $enabledWidgets->where('type', 'json')->count();
                $showAllTab = ! (($enabledWidgets->count() === $haWidgetCount && $jsonWidgetCount === 0) || ($enabledWidgets->count() === $jsonWidgetCount && $haWidgetCount === 0));
                $visibleFilterTabs = ($showAllTab ? 1 : 0) + ($haWidgetCount > 0 ? 1 : 0) + ($jsonWidgetCount > 0 ? 1 : 0);
                $showWidgetFiltersBar = $showWidgetFilters && $visibleFilterTabs > 1;
            @endphp
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-base font-semibold text-main">Status Widgets</h2>
                <p class="muted-text text-xs">Aggiornamento automatico</p>
            </div>

            @if ($showWidgetFiltersBar)
                <div class="mb-4 flex flex-wrap gap-2">
                    @if ($showAllTab)
                        <button type="button" class="tab-btn" :class="activeTab === 'all' ? 'tab-btn-active' : ''" @click="activeTab = 'all'">
                            Tutti ({{ $enabledWidgets->count() }})
                        </button>
                    @endif
                    @if ($haWidgetCount > 0)
                        <button type="button" class="tab-btn" :class="activeTab === 'ha_entity' ? 'tab-btn-active' : ''" @click="activeTab = 'ha_entity'">
                            Home Assistant ({{ $haWidgetCount }})
                        </button>
                    @endif
                    @if ($jsonWidgetCount > 0)
                        <button type="button" class="tab-btn" :class="activeTab === 'json' ? 'tab-btn-active' : ''" @click="activeTab = 'json'">
                            JSON API ({{ $jsonWidgetCount }})
                        </button>
                    @endif
                </div>
            @endif

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3 sm:gap-4">
                @forelse ($enabledWidgets as $widget)
                    <article x-data="widgetCard({ id: {{ $widget->id }}, title: @js($widget->title), type: @js($widget->type), refreshSeconds: {{ $widget->refresh_seconds }} })"
                            x-init="init()"
                            x-show="matches(type)"
                            class="glass-panel"
                            :class="[cardClass, isSceneCard ? 'scene-card-widget' : '']">
                        <template x-if="isSceneCard">
                            <div>
                                <button type="button"
                                        class="scene-card-button"
                                        :class="isEditorMode ? 'dnd-drag-surface' : ''"
                                        :disabled="controlBusy || !canControl"
                                        @click="sendAction(quickAction)">
                                    <span class="scene-card-title" x-text="displayTitle"></span>
                                </button>
                            </div>
                        </template>

                        <template x-if="!isSceneCard">
                            <div>
                                <div class="mb-3 grid grid-cols-[minmax(0,1fr)_auto] items-start gap-2">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <img x-show="isPiHole" :src="piHoleLogoUrl" alt="Pi-hole" class="pihole-chip-logo" />
                                        <span x-show="!isPiHole" class="domain-chip" :class="domainChipClass" x-text="domainChipText"></span>
                                        <h3 class="text-sm font-semibold text-main" x-text="displayTitle"></h3>
                                    </div>
                                    <span class="status-bubble"
                                          :class="state === 'ok' ? 'status-bubble-online' : (state === 'pending' ? 'status-bubble-pending' : 'status-bubble-offline')"
                                          :title="`${stateLabel} - ${metaText}`"
                                          :aria-label="`${stateLabel} - ${metaText}`"></span>
                                    <span class="sr-only" x-text="`${stateLabel} - ${metaText}`"></span>
                                </div>

                                <template x-if="state === 'pending'">
                                    <div class="mb-3 space-y-2">
                                        <div class="skeleton h-6 w-1/2"></div>
                                        <div class="skeleton h-4 w-2/3"></div>
                                    </div>
                                </template>
                                <p class="param-value mb-2" x-show="state !== 'pending' && !showPiHoleCombo && !showSpeedtestCombo" :class="valueClass" x-text="valueText">Caricamento dati...</p>
                                <p class="muted-text mb-1 text-xs" x-show="state !== 'pending' && !showPiHoleCombo && !showSpeedtestCombo && subText" x-text="subText"></p>

                                <div class="mb-2 grid grid-cols-1 gap-2 sm:grid-cols-2" x-show="showPiHoleCombo">
                                    <template x-for="stat in piHoleStats" :key="stat.key">
                                        <div class="rounded-lg border border-white/15 bg-white/[0.03] px-2 py-1.5">
                                            <p class="muted-text text-[10px] uppercase tracking-wide" x-text="stat.label"></p>
                                            <p class="text-xs font-semibold text-main" x-text="stat.value"></p>
                                        </div>
                                    </template>
                                </div>

                                <div class="mb-2 speedtest-strip" x-show="showSpeedtestCombo">
                                    <template x-for="stat in speedtestStats" :key="stat.key">
                                        <div class="speedtest-stat">
                                            <p class="speedtest-stat-label">
                                                <span x-show="stat.icon === 'down'">↓</span>
                                                <span x-show="stat.icon === 'up'">↑</span>
                                                <span x-show="stat.icon === 'ping'">◉</span>
                                                <span x-text="stat.label"></span>
                                            </p>
                                            <p class="speedtest-stat-value" x-text="stat.value"></p>
                                        </div>
                                    </template>
                                </div>

                                <div class="mb-2 grid grid-cols-2 gap-2" x-show="showMetrics">
                                    <div class="rounded-lg border border-white/15 bg-white/[0.03] px-2 py-1.5">
                                        <p class="muted-text text-[10px] uppercase tracking-wide" x-text="metricLeftLabel"></p>
                                        <p class="text-xs font-semibold text-main" x-text="metricLeftValue"></p>
                                    </div>
                                    <div class="rounded-lg border border-white/15 bg-white/[0.03] px-2 py-1.5">
                                        <p class="muted-text text-[10px] uppercase tracking-wide" x-text="metricRightLabel"></p>
                                        <p class="text-xs font-semibold text-main" x-text="metricRightValue"></p>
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
                                        <input type="range" min="0" max="100" step="1" x-model.number="dimmerValue" @input="queueDimmerUpdate()" :disabled="controlBusy" class="w-full accent-yellow-500" />
                                        <span class="muted-text w-12 text-right text-xs" x-text="`${dimmerValue}%`"></span>
                                    </div>
                                    <div class="flex items-center gap-2" x-show="controlPanelOpen && canColor">
                                        <input type="color" x-model="colorHex" @input="queueColorUpdate()" :disabled="controlBusy" class="h-9 w-12 rounded border border-white/20 bg-white/10 p-1" />
                                        <span class="muted-text text-xs" x-text="colorHex.toUpperCase()"></span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </article>
                @empty
                    <p class="muted-text col-span-full rounded-xl border border-dashed border-white/20 px-4 py-6 text-sm">Nessun widget configurato.</p>
                @endforelse
            </div>
        </section>
    @endif

    @if ($mode === 'editor')
        <section>
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-base font-semibold text-main">Shortcuts</h2>
                <div class="flex items-center gap-2">
                    <a href="{{ route('integrations.home-assistant.index') }}" class="tab-btn">Home Assistant</a>
                    <a href="{{ route('settings.index') }}" class="tab-btn">Impostazioni</a>
                </div>
            </div>

            <div class="dnd-grid grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4" data-dnd-list="shortcuts">
                @foreach ($enabledShortcuts as $shortcut)
                    @php
                        $style = $colorStyles[$shortcut->color ?? 'slate'] ?? $colorStyles['slate'];
                    @endphp
                    <article class="glass-panel group dnd-sort-item cursor-pointer transition hover:-translate-y-0.5 hover:bg-white/[0.06] {{ $style['card'] }}"
                             wire:key="shortcut-editor-{{ $shortcut->id }}"
                             data-id="{{ $shortcut->id }}"
                             data-kind="shortcut">
                        <div class="mb-2 flex items-start justify-between gap-2">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg {{ $style['icon'] }}">
                                <x-shortcut-icon :name="$shortcut->icon" class="h-5 w-5" />
                            </span>
                            <div class="flex items-center gap-1">
                                <button type="button"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-white/15 bg-white/[0.04] text-slate-200 transition hover:bg-white/[0.12]"
                                        wire:click.stop="openEditShortcut({{ $shortcut->id }})"
                                        title="Modifica shortcut"
                                        aria-label="Modifica shortcut">
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path d="M13.586 3.586a2 2 0 0 1 2.828 2.828l-8.5 8.5A2 2 0 0 1 6.5 15.5H4.75a.75.75 0 0 1-.75-.75V13a2 2 0 0 1 .586-1.414l9-8ZM5.5 13.75v.25h.25l7.98-7.98-.25-.25-7.98 7.98Z" />
                                    </svg>
                                </button>
                                <button type="button"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-rose-400/30 bg-rose-500/10 text-rose-200 transition hover:bg-rose-500/20"
                                        wire:click.stop="deleteShortcut({{ $shortcut->id }})"
                                        wire:confirm="Eliminare questo shortcut?"
                                        title="Rimuovi shortcut"
                                        aria-label="Rimuovi shortcut">
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M8.75 2.5a.75.75 0 0 0-.75.75V4H5.75a.75.75 0 0 0 0 1.5h.493l.724 10.15A2 2 0 0 0 8.962 17.5h2.076a2 2 0 0 0 1.995-1.85l.724-10.15h.493a.75.75 0 0 0 0-1.5H12V3.25a.75.75 0 0 0-.75-.75h-2.5Zm1.25 3a.75.75 0 0 1 .75.75v7a.75.75 0 0 1-1.5 0v-7A.75.75 0 0 1 10 5.5Z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <p class="truncate text-sm font-medium text-main">{{ $shortcut->title }}</p>
                        <p class="muted-text mt-1 truncate text-xs">{{ parse_url($shortcut->url, PHP_URL_HOST) }}</p>
                    </article>
                @endforeach

                <button type="button" class="editor-add-card" wire:click="openCreateShortcut" title="Aggiungi shortcut">
                    <span class="editor-add-plus">+</span>
                </button>
            </div>
        </section>

        <section x-data="{ activeTab: @js('all'), matches(type) { return this.activeTab === 'all' || (this.activeTab === 'ha_entity' ? ['ha_entity', 'ha_env_combo', 'ha_pihole_combo', 'ha_speedtest_combo'].includes(type) : this.activeTab === type); } }">
            @php
                $haWidgetCount = $enabledWidgets->whereIn('type', ['ha_entity', 'ha_env_combo', 'ha_pihole_combo', 'ha_speedtest_combo'])->count();
                $jsonWidgetCount = $enabledWidgets->where('type', 'json')->count();
                $showAllTab = ! (($enabledWidgets->count() === $haWidgetCount && $jsonWidgetCount === 0) || ($enabledWidgets->count() === $jsonWidgetCount && $haWidgetCount === 0));
                $visibleFilterTabs = ($showAllTab ? 1 : 0) + ($haWidgetCount > 0 ? 1 : 0) + ($jsonWidgetCount > 0 ? 1 : 0);
                $showWidgetFiltersBar = $showWidgetFilters && $visibleFilterTabs > 1;
            @endphp
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-base font-semibold text-main">Status Widgets</h2>
                <p class="muted-text text-xs">Aggiornamento automatico</p>
            </div>

            @if ($showWidgetFiltersBar)
                <div class="mb-4 flex flex-wrap gap-2">
                    @if ($showAllTab)
                        <button type="button" class="tab-btn" :class="activeTab === 'all' ? 'tab-btn-active' : ''" @click="activeTab = 'all'">
                            Tutti ({{ $enabledWidgets->count() }})
                        </button>
                    @endif
                    @if ($haWidgetCount > 0)
                        <button type="button" class="tab-btn" :class="activeTab === 'ha_entity' ? 'tab-btn-active' : ''" @click="activeTab = 'ha_entity'">
                            Home Assistant ({{ $haWidgetCount }})
                        </button>
                    @endif
                    @if ($jsonWidgetCount > 0)
                        <button type="button" class="tab-btn" :class="activeTab === 'json' ? 'tab-btn-active' : ''" @click="activeTab = 'json'">
                            JSON API ({{ $jsonWidgetCount }})
                        </button>
                    @endif
                </div>
            @endif

            <div class="dnd-grid grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3 sm:gap-4" data-dnd-list="widgets">
                @foreach ($enabledWidgets as $widget)
                    <article x-data="widgetCard({ id: {{ $widget->id }}, title: @js($widget->title), type: @js($widget->type), refreshSeconds: {{ $widget->refresh_seconds }}, editorMode: true })"
                            x-init="init()"
                            x-show="matches(type)"
                            class="glass-panel dnd-sort-item"
                            wire:key="widget-editor-{{ $widget->id }}"
                            data-id="{{ $widget->id }}"
                            data-kind="widget"
                            :class="[cardClass, isSceneCard ? 'scene-card-widget' : '']"
                            >
                        <template x-if="isSceneCard">
                            <div>
                                <button type="button"
                                        class="scene-card-button"
                                        :class="isEditorMode ? 'dnd-drag-surface' : ''"
                                        :disabled="controlBusy || !canControl"
                                        @click="sendAction(quickAction)">
                                    <span class="scene-card-title" x-text="displayTitle"></span>
                                </button>
                            </div>
                        </template>

                        <template x-if="!isSceneCard">
                            <div>
                                <div class="mb-3 grid grid-cols-[minmax(0,1fr)_auto] items-start gap-2">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <img x-show="isPiHole" :src="piHoleLogoUrl" alt="Pi-hole" class="pihole-chip-logo" />
                                        <span x-show="!isPiHole" class="domain-chip" :class="domainChipClass" x-text="domainChipText"></span>
                                        <h3 class="text-sm font-semibold text-main" x-text="displayTitle"></h3>
                                    </div>
                                    <div class="flex items-center gap-1">
                                        <span class="status-bubble"
                                              :class="state === 'ok' ? 'status-bubble-online' : (state === 'pending' ? 'status-bubble-pending' : 'status-bubble-offline')"
                                              :title="`${stateLabel} - ${metaText}`"
                                              :aria-label="`${stateLabel} - ${metaText}`"></span>
                                        <button type="button"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-rose-400/30 bg-rose-500/10 text-rose-200 transition hover:bg-rose-500/20"
                                                wire:click.stop="deleteWidget({{ $widget->id }})"
                                                wire:confirm="Eliminare questo widget?"
                                                title="Rimuovi widget"
                                                aria-label="Rimuovi widget">
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M8.75 2.5a.75.75 0 0 0-.75.75V4H5.75a.75.75 0 0 0 0 1.5h.493l.724 10.15A2 2 0 0 0 8.962 17.5h2.076a2 2 0 0 0 1.995-1.85l.724-10.15h.493a.75.75 0 0 0 0-1.5H12V3.25a.75.75 0 0 0-.75-.75h-2.5Zm1.25 3a.75.75 0 0 1 .75.75v7a.75.75 0 0 1-1.5 0v-7A.75.75 0 0 1 10 5.5Z" clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                                <p class="param-value mb-2" x-show="state !== 'pending' && !showPiHoleCombo && !showSpeedtestCombo" :class="valueClass" x-text="valueText">Caricamento dati...</p>
                                <p class="muted-text mb-1 text-xs" x-show="state !== 'pending' && !showPiHoleCombo && !showSpeedtestCombo && subText" x-text="subText"></p>

                                <div class="mb-2 grid grid-cols-1 gap-2 sm:grid-cols-2" x-show="showPiHoleCombo">
                                    <template x-for="stat in piHoleStats" :key="stat.key">
                                        <div class="rounded-lg border border-white/15 bg-white/[0.03] px-2 py-1.5">
                                            <p class="muted-text text-[10px] uppercase tracking-wide" x-text="stat.label"></p>
                                            <p class="text-xs font-semibold text-main" x-text="stat.value"></p>
                                        </div>
                                    </template>
                                </div>

                                <div class="mb-2 speedtest-strip" x-show="showSpeedtestCombo">
                                    <template x-for="stat in speedtestStats" :key="stat.key">
                                        <div class="speedtest-stat">
                                            <p class="speedtest-stat-label">
                                                <span x-show="stat.icon === 'down'">↓</span>
                                                <span x-show="stat.icon === 'up'">↑</span>
                                                <span x-show="stat.icon === 'ping'">◉</span>
                                                <span x-text="stat.label"></span>
                                            </p>
                                            <p class="speedtest-stat-value" x-text="stat.value"></p>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </article>
                @endforeach

                <button type="button" class="editor-add-card min-h-[220px]" wire:click="openWidgetPicker" title="Aggiungi widget">
                    <span class="editor-add-plus">+</span>
                </button>
            </div>
        </section>
    @endif

    <div x-cloak
         x-show="openModal"
         x-transition.opacity
         class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/70 p-3 sm:items-center sm:p-6">
        <div class="glass-panel w-full max-w-3xl" @click.outside="$wire.closeModal()">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h3 class="text-base font-semibold text-main">
                    @if ($modalType === 'widget-picker')
                        Nuovo Widget
                    @else
                        {{ $editing ? 'Modifica' : 'Nuovo' }} {{ $modalType === 'shortcut' ? 'Shortcut' : 'Widget' }}
                    @endif
                </h3>
                <button type="button" class="btn-secondary" wire:click="closeModal">Chiudi</button>
            </div>

            @if ($modalType === 'widget-picker')
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <button type="button" class="glass-panel text-left transition hover:bg-white/[0.08]" wire:click="openCreateWidget('json')">
                        <p class="text-sm font-semibold text-main">Nuovo Widget JSON</p>
                        <p class="muted-text mt-1 text-xs">Crea un widget con endpoint API JSON.</p>
                    </button>
                    <a href="{{ route('integrations.home-assistant.index') }}" class="glass-panel text-left transition hover:bg-white/[0.08]">
                        <p class="text-sm font-semibold text-main">Apri Home Assistant Editor</p>
                        <p class="muted-text mt-1 text-xs">Consulta entità/dispositivi e aggiungi widget HA.</p>
                    </a>
                </div>
            @endif

            @if ($modalType === 'shortcut')
                <form wire:submit="saveShortcut" class="space-y-3">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label>
                            <span class="muted-text mb-1 block text-xs font-medium">Titolo</span>
                            <input type="text" class="input" wire:model="shortcutForm.title" required />
                            @error('shortcutForm.title') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                        </label>
                        <label>
                            <span class="muted-text mb-1 block text-xs font-medium">URL</span>
                            <input type="text" class="input" wire:model="shortcutForm.url" required />
                            @error('shortcutForm.url') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                        </label>
                    </div>

                    <div>
                        <p class="muted-text mb-2 text-xs font-medium">Icona</p>
                        <div class="grid grid-cols-6 gap-2 sm:grid-cols-8">
                            @foreach ($shortcutIcons as $iconName)
                                <button type="button"
                                        wire:click="$set('shortcutForm.icon', '{{ $iconName }}')"
                                        @class([
                                            'inline-flex h-10 items-center justify-center rounded-lg border',
                                            'border-sky-500 bg-sky-50 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300' => $shortcutForm['icon'] === $iconName,
                                            'border-slate-300 text-slate-600 dark:border-slate-700 dark:text-slate-300' => $shortcutForm['icon'] !== $iconName,
                                        ])>
                                    <x-shortcut-icon :name="$iconName" class="h-4 w-4" />
                                </button>
                            @endforeach
                        </div>
                        @error('shortcutForm.icon') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                    </div>

                    <p class="muted-text text-xs">Il colore della card viene assegnato automaticamente in base all'icona.</p>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label>
                            <span class="muted-text mb-1 block text-xs font-medium">Ordine</span>
                            <input type="number" class="input" wire:model="shortcutForm.order" min="0" />
                            @error('shortcutForm.order') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                        </label>
                        <div class="mt-6 space-y-2">
                            <label class="check-field">
                                <input type="checkbox" wire:model="shortcutForm.enabled" class="h-4 w-4 rounded border-slate-400 bg-slate-100 dark:border-slate-600 dark:bg-slate-800" />
                                Enabled
                            </label>
                            <label class="check-field">
                                <input type="checkbox" wire:model="shortcutForm.local_only" class="h-4 w-4 rounded border-slate-400 bg-slate-100 dark:border-slate-600 dark:bg-slate-800" />
                                Solo rete locale
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary">Salva Shortcut</button>
                    </div>
                </form>
            @endif

            @if ($modalType === 'widget')
                <form wire:submit="saveWidget" class="space-y-3">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label>
                            <span class="muted-text mb-1 block text-xs font-medium">Key</span>
                            <input type="text" class="input" wire:model="widgetForm.key" required />
                            @error('widgetForm.key') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                        </label>
                        <label>
                            <span class="muted-text mb-1 block text-xs font-medium">Titolo</span>
                            <input type="text" class="input" wire:model="widgetForm.title" required />
                            @error('widgetForm.title') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                        </label>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label>
                            <span class="muted-text mb-1 block text-xs font-medium">Tipo</span>
                            <select class="input" wire:model.live="widgetForm.type">
                                <option value="json">json</option>
                                <option value="ha_entity">ha_entity</option>
                                <option value="ha_env_combo">ha_env_combo</option>
                                <option value="ha_pihole_combo">ha_pihole_combo</option>
                                <option value="ha_speedtest_combo">ha_speedtest_combo</option>
                            </select>
                            @error('widgetForm.type') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                        </label>
                        <label>
                            <span class="muted-text mb-1 block text-xs font-medium">Endpoint / Entity ID</span>
                            <input type="text" class="input" wire:model="widgetForm.endpoint_url" placeholder="https://... o sensor.nome o sensor.temp|sensor.humidity" />
                            @error('widgetForm.endpoint_url') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                        </label>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <label>
                            <span class="muted-text mb-1 block text-xs font-medium">Refresh (sec)</span>
                            <input type="number" class="input" wire:model="widgetForm.refresh_seconds" min="5" />
                            @error('widgetForm.refresh_seconds') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                        </label>
                        <label>
                            <span class="muted-text mb-1 block text-xs font-medium">Ordine</span>
                            <input type="number" class="input" wire:model="widgetForm.order" min="0" />
                            @error('widgetForm.order') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                        </label>
                        <label class="check-field mt-6">
                            <input type="checkbox" wire:model="widgetForm.enabled" class="h-4 w-4 rounded border-slate-400 bg-slate-100 dark:border-slate-600 dark:bg-slate-800" />
                            Enabled
                        </label>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary">Salva Widget</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
