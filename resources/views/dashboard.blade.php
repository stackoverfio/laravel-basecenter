<x-layouts.app :title="'Base Center'" :heading="'Dashboard'">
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
        ];
    @endphp

    <div class="section-stack">
    <section>
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-base font-semibold text-main">Shortcuts</h2>
            <p class="muted-text text-xs">Apertura in nuova tab</p>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            @forelse ($shortcuts as $shortcut)
                @php($style = $colorStyles[$shortcut->color ?? 'slate'] ?? $colorStyles['slate'])
                <a href="{{ $shortcut->url }}" target="_blank" rel="noopener noreferrer" class="glass-panel group transition hover:-translate-y-0.5 hover:bg-white/[0.06] {{ $style['card'] }}">
                    <div class="mb-2 inline-flex h-9 w-9 items-center justify-center rounded-lg {{ $style['icon'] }}">
                        <x-shortcut-icon :name="$shortcut->icon" class="h-5 w-5" />
                    </div>
                    <p class="truncate text-sm font-medium text-main">{{ $shortcut->title }}</p>
                    <p class="muted-text mt-1 truncate text-xs">{{ parse_url($shortcut->url, PHP_URL_HOST) }}</p>
                    @if ($shortcut->color)
                        <p class="muted-text mt-1 text-[11px] uppercase tracking-wider">{{ $shortcut->color }}</p>
                    @endif
                </a>
            @empty
                <p class="muted-text col-span-full rounded-xl border border-dashed border-white/20 px-4 py-6 text-sm">Nessuno shortcut configurato.</p>
            @endforelse
        </div>
    </section>

    <section x-data="{ activeTab: 'all', matches(type) { return this.activeTab === 'all' || this.activeTab === type; } }">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-base font-semibold text-main">Status Widgets</h2>
            <p class="muted-text text-xs">Aggiornamento automatico</p>
        </div>

        <div class="mb-4 flex flex-wrap gap-2">
            <button type="button"
                    class="tab-btn"
                    :class="activeTab === 'all' ? 'tab-btn-active' : ''"
                    @click="activeTab = 'all'">
                Tutti ({{ $widgets->count() }})
            </button>
            <button type="button"
                    class="tab-btn"
                    :class="activeTab === 'ha_entity' ? 'tab-btn-active' : ''"
                    @click="activeTab = 'ha_entity'">
                Home Assistant ({{ $widgets->where('type', 'ha_entity')->count() }})
            </button>
            <button type="button"
                    class="tab-btn"
                    :class="activeTab === 'json' ? 'tab-btn-active' : ''"
                    @click="activeTab = 'json'">
                JSON API ({{ $widgets->where('type', 'json')->count() }})
            </button>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3 sm:gap-4">
            @forelse ($widgets as $widget)
                <article x-data="widgetCard({ id: {{ $widget->id }}, title: @js($widget->title), type: @js($widget->type), refreshSeconds: {{ $widget->refresh_seconds }} })"
                         x-init="init()"
                         x-show="matches(type)"
                         class="glass-panel"
                         :class="cardClass">
                    <div class="mb-3 grid grid-cols-[minmax(0,1fr)_auto] items-start gap-2">
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="domain-chip" :class="domainChipClass" x-text="domainChipText"></span>
                            <h3 class="text-sm font-semibold text-main" x-text="title"></h3>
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
                    Nessun widget configurato. Vai su Editor o Home Assistant per aggiungerne.
                </p>
            @endforelse
        </div>
    </section>
    </div>

</x-layouts.app>
