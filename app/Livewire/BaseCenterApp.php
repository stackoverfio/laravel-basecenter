<?php

namespace App\Livewire;

use App\Models\AppSetting;
use App\Models\Shortcut;
use App\Models\Widget;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

class BaseCenterApp extends Component
{
    private const SHORTCUT_COLORS = AppSetting::SHORTCUT_COLORS;

    private const SHORTCUT_ICONS = AppSetting::SHORTCUT_ICONS;

    #[Url(as: 'mode', except: 'dashboard')]
    public string $mode = 'dashboard';

    public string $editorTab = 'shortcuts';

    public string $shortcutSearch = '';

    public string $widgetSearch = '';

    public bool $showModal = false;

    public string $modalType = 'shortcut';

    public bool $editing = false;

    public ?int $editingId = null;

    public array $shortcutForm = [
        'title' => '',
        'url' => '',
        'icon' => 'link',
        'color' => 'slate',
        'order' => 10,
        'enabled' => true,
        'local_only' => false,
    ];

    public array $widgetForm = [
        'key' => '',
        'title' => '',
        'type' => 'json',
        'endpoint_url' => '',
        'refresh_seconds' => 30,
        'order' => 10,
        'enabled' => true,
    ];

    public function mount(): void
    {
        if (! in_array($this->mode, ['dashboard', 'editor'], true)) {
            $this->mode = 'dashboard';
        }
    }

    public function switchMode(string $mode): void
    {
        if (! in_array($mode, ['dashboard', 'editor'], true)) {
            return;
        }

        $this->mode = $mode;
    }

    public function openCreateShortcut(): void
    {
        $this->editing = false;
        $this->editingId = null;
        $this->modalType = 'shortcut';

        $iconColors = $this->shortcutIconColorDefaults();
        $defaultIcon = 'link';
        $nextOrder = ((int) Shortcut::query()->max('order')) + 10;

        $this->shortcutForm = [
            'title' => '',
            'url' => '',
            'icon' => $defaultIcon,
            'color' => $iconColors[$defaultIcon] ?? 'slate',
            'order' => $nextOrder > 0 ? $nextOrder : 10,
            'enabled' => true,
            'local_only' => false,
        ];

        $this->resetValidation();
        $this->showModal = true;
    }

    public function openEditShortcut(int $shortcutId): void
    {
        $shortcut = Shortcut::query()->findOrFail($shortcutId);

        $this->editing = true;
        $this->editingId = $shortcut->id;
        $this->modalType = 'shortcut';
        $this->shortcutForm = [
            'title' => $shortcut->title,
            'url' => $shortcut->url,
            'icon' => $shortcut->icon,
            'color' => $shortcut->color ?: 'slate',
            'order' => (int) $shortcut->order,
            'enabled' => (bool) $shortcut->enabled,
            'local_only' => (bool) $shortcut->local_only,
        ];

        $this->resetValidation();
        $this->showModal = true;
    }

    public function saveShortcut(): void
    {
        $iconColors = $this->shortcutIconColorDefaults();
        $validated = $this->validate([
            'shortcutForm.title' => ['required', 'string', 'max:120'],
            'shortcutForm.url' => ['required', 'url:http,https', 'max:2048'],
            'shortcutForm.icon' => ['required', Rule::in(self::SHORTCUT_ICONS)],
            'shortcutForm.order' => ['required', 'integer', 'min:0', 'max:100000'],
            'shortcutForm.enabled' => ['boolean'],
            'shortcutForm.local_only' => ['boolean'],
        ]);

        $payload = [
            'title' => $validated['shortcutForm']['title'],
            'url' => $validated['shortcutForm']['url'],
            'icon' => $validated['shortcutForm']['icon'],
            'color' => $iconColors[$validated['shortcutForm']['icon']] ?? 'slate',
            'order' => (int) $validated['shortcutForm']['order'],
            'enabled' => (bool) $validated['shortcutForm']['enabled'],
            'local_only' => (bool) $validated['shortcutForm']['local_only'],
        ];

        if ($this->editing && $this->editingId) {
            Shortcut::query()->findOrFail($this->editingId)->update($payload);
            session()->flash('status', 'Shortcut aggiornato.');
        } else {
            Shortcut::query()->create($payload);
            session()->flash('status', 'Shortcut creato.');
        }

        $this->closeModal();
    }

    public function toggleShortcut(int $shortcutId): void
    {
        $shortcut = Shortcut::query()->findOrFail($shortcutId);
        $shortcut->update(['enabled' => ! $shortcut->enabled]);
        session()->flash('status', 'Shortcut aggiornato.');
    }

    public function updatedShortcutFormIcon(string $icon): void
    {
        if ($this->modalType !== 'shortcut') {
            return;
        }

        $iconColors = $this->shortcutIconColorDefaults();
        if (isset($iconColors[$icon])) {
            $this->shortcutForm['color'] = $iconColors[$icon];
        }
    }

    public function moveShortcut(int $draggedId, int $targetId): void
    {
        if ($draggedId === $targetId) {
            return;
        }

        $ordered = Shortcut::query()->ordered()->get();
        $dragged = $ordered->firstWhere('id', $draggedId);
        $target = $ordered->firstWhere('id', $targetId);
        if (! $dragged || ! $target) {
            return;
        }

        $withoutDragged = $ordered->reject(fn (Shortcut $item) => $item->id === $draggedId)->values();
        $targetIndex = $withoutDragged->search(fn (Shortcut $item) => $item->id === $targetId);
        if ($targetIndex === false) {
            return;
        }

        $newOrder = $withoutDragged->slice(0, $targetIndex)
            ->push($dragged)
            ->concat($withoutDragged->slice($targetIndex))
            ->values();

        DB::transaction(function () use ($newOrder): void {
            foreach ($newOrder as $index => $shortcut) {
                $order = ($index + 1) * 10;
                if ((int) $shortcut->order !== $order) {
                    $shortcut->update(['order' => $order]);
                }
            }
        });
    }

    public function reorderShortcuts(array $orderedIds): void
    {
        $orderedIds = collect($orderedIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values()
            ->all();

        if ($orderedIds === []) {
            return;
        }

        $existingCount = Shortcut::query()->whereIn('id', $orderedIds)->count();
        if ($existingCount !== count($orderedIds)) {
            return;
        }

        DB::transaction(function () use ($orderedIds): void {
            foreach ($orderedIds as $index => $id) {
                Shortcut::query()->whereKey($id)->update([
                    'order' => ($index + 1) * 10,
                ]);
            }
        });
    }

    public function moveWidget(int $draggedId, int $targetId): void
    {
        if ($draggedId === $targetId) {
            return;
        }

        $ordered = Widget::query()->ordered()->get();
        $dragged = $ordered->firstWhere('id', $draggedId);
        $target = $ordered->firstWhere('id', $targetId);
        if (! $dragged || ! $target) {
            return;
        }

        $withoutDragged = $ordered->reject(fn (Widget $item) => $item->id === $draggedId)->values();
        $targetIndex = $withoutDragged->search(fn (Widget $item) => $item->id === $targetId);
        if ($targetIndex === false) {
            return;
        }

        $newOrder = $withoutDragged->slice(0, $targetIndex)
            ->push($dragged)
            ->concat($withoutDragged->slice($targetIndex))
            ->values();

        DB::transaction(function () use ($newOrder): void {
            foreach ($newOrder as $index => $widget) {
                $order = ($index + 1) * 10;
                if ((int) $widget->order !== $order) {
                    $widget->update(['order' => $order]);
                }
            }
        });
    }

    public function reorderWidgets(array $orderedIds): void
    {
        $orderedIds = collect($orderedIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values()
            ->all();

        if ($orderedIds === []) {
            return;
        }

        $existingCount = Widget::query()->whereIn('id', $orderedIds)->count();
        if ($existingCount !== count($orderedIds)) {
            return;
        }

        DB::transaction(function () use ($orderedIds): void {
            foreach ($orderedIds as $index => $id) {
                Widget::query()->whereKey($id)->update([
                    'order' => ($index + 1) * 10,
                ]);
            }
        });
    }

    public function deleteShortcut(int $shortcutId): void
    {
        Shortcut::query()->findOrFail($shortcutId)->delete();
        session()->flash('status', 'Shortcut eliminato.');
    }

    public function openWidgetPicker(): void
    {
        $this->editing = false;
        $this->editingId = null;
        $this->modalType = 'widget-picker';
        $this->resetValidation();
        $this->showModal = true;
    }

    public function openCreateWidget(string $type = 'json'): void
    {
        $allowedTypes = ['json', 'ha_entity', 'ha_env_combo', 'ha_pihole_combo', 'ha_speedtest_combo'];
        if (! in_array($type, $allowedTypes, true)) {
            $type = 'json';
        }

        $this->editing = false;
        $this->editingId = null;
        $this->modalType = 'widget';

        $nextOrder = ((int) Widget::query()->max('order')) + 10;

        $this->widgetForm = [
            'key' => '',
            'title' => '',
            'type' => $type,
            'endpoint_url' => '',
            'refresh_seconds' => 30,
            'order' => $nextOrder > 0 ? $nextOrder : 10,
            'enabled' => true,
        ];

        $this->resetValidation();
        $this->showModal = true;
    }

    public function openEditWidget(int $widgetId): void
    {
        $widget = Widget::query()->findOrFail($widgetId);

        $this->editing = true;
        $this->editingId = $widget->id;
        $this->modalType = 'widget';
        $this->widgetForm = [
            'key' => $widget->key,
            'title' => $widget->title,
            'type' => $widget->type,
            'endpoint_url' => $widget->endpoint_url ?: '',
            'refresh_seconds' => (int) $widget->refresh_seconds,
            'order' => (int) $widget->order,
            'enabled' => (bool) $widget->enabled,
        ];

        $this->resetValidation();
        $this->showModal = true;
    }

    public function saveWidget(): void
    {
        $widgetId = $this->editing ? $this->editingId : null;

        $validated = $this->validate([
            'widgetForm.key' => [
                'required',
                'string',
                'max:80',
                'alpha_dash:ascii',
                Rule::unique('widgets', 'key')->ignore($widgetId),
            ],
            'widgetForm.title' => ['required', 'string', 'max:120'],
            'widgetForm.type' => ['required', Rule::in(['json', 'ha_entity', 'ha_env_combo', 'ha_pihole_combo', 'ha_speedtest_combo'])],
            'widgetForm.endpoint_url' => ['nullable', 'string', 'max:2048'],
            'widgetForm.refresh_seconds' => ['required', 'integer', 'min:5', 'max:3600'],
            'widgetForm.order' => ['required', 'integer', 'min:0', 'max:100000'],
            'widgetForm.enabled' => ['boolean'],
        ]);

        $type = $validated['widgetForm']['type'];
        $endpoint = trim((string) $validated['widgetForm']['endpoint_url']);

        if ($type === 'json') {
            if ($endpoint === '' || ! filter_var($endpoint, FILTER_VALIDATE_URL)) {
                $this->addError('widgetForm.endpoint_url', 'Per i widget json serve un URL valido (http/https).');
                return;
            }

            if (! Str::startsWith($endpoint, ['http://', 'https://'])) {
                $this->addError('widgetForm.endpoint_url', 'L\'URL deve iniziare con http:// o https://.');
                return;
            }
        }

        if ($type === 'ha_entity' && $endpoint !== '' && ! preg_match('/^[a-z0-9_]+\.[a-z0-9_]+$/i', $endpoint)) {
            $this->addError('widgetForm.endpoint_url', 'Per ha_entity usa entity_id valido (es. sensor.temperature).');
            return;
        }

        if ($type === 'ha_env_combo') {
            $parts = array_map('trim', explode('|', $endpoint, 2));
            if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
                $this->addError('widgetForm.endpoint_url', 'Per ha_env_combo usa formato sensor.temp|sensor.humidity');
                return;
            }

            if (! preg_match('/^[a-z0-9_]+\.[a-z0-9_]+$/i', $parts[0]) || ! preg_match('/^[a-z0-9_]+\.[a-z0-9_]+$/i', $parts[1])) {
                $this->addError('widgetForm.endpoint_url', 'Entita non valide per ha_env_combo.');
                return;
            }
        }

        if ($type === 'ha_pihole_combo') {
            $parts = array_map('trim', explode('|', $endpoint));
            if (count($parts) !== 5 || collect($parts)->contains(fn ($item) => $item === '')) {
                $this->addError('widgetForm.endpoint_url', 'Per ha_pihole_combo usa 5 entita separate da |.');
                return;
            }

            foreach ($parts as $entityId) {
                if (! preg_match('/^[a-z0-9_]+\.[a-z0-9_]+$/i', $entityId)) {
                    $this->addError('widgetForm.endpoint_url', 'Entita non valide per ha_pihole_combo.');
                    return;
                }
            }
        }

        if ($type === 'ha_speedtest_combo') {
            $parts = array_map('trim', explode('|', $endpoint));
            if (count($parts) !== 3 || collect($parts)->contains(fn ($item) => $item === '')) {
                $this->addError('widgetForm.endpoint_url', 'Per ha_speedtest_combo usa 3 entita separate da |.');
                return;
            }

            foreach ($parts as $entityId) {
                if (! preg_match('/^[a-z0-9_]+\.[a-z0-9_]+$/i', $entityId)) {
                    $this->addError('widgetForm.endpoint_url', 'Entita non valide per ha_speedtest_combo.');
                    return;
                }
            }
        }

        $payload = [
            'key' => $validated['widgetForm']['key'],
            'title' => $validated['widgetForm']['title'],
            'type' => $type,
            'endpoint_url' => $endpoint !== '' ? $endpoint : null,
            'refresh_seconds' => (int) $validated['widgetForm']['refresh_seconds'],
            'order' => (int) $validated['widgetForm']['order'],
            'enabled' => (bool) $validated['widgetForm']['enabled'],
        ];

        if ($this->editing && $widgetId) {
            Widget::query()->findOrFail($widgetId)->update($payload);
            session()->flash('status', 'Widget aggiornato.');
        } else {
            Widget::query()->create($payload);
            session()->flash('status', 'Widget creato.');
        }

        $this->closeModal();
    }

    public function toggleWidget(int $widgetId): void
    {
        $widget = Widget::query()->findOrFail($widgetId);
        $widget->update(['enabled' => ! $widget->enabled]);
        session()->flash('status', 'Widget aggiornato.');
    }

    public function deleteWidget(int $widgetId): void
    {
        Widget::query()->findOrFail($widgetId)->delete();
        session()->flash('status', 'Widget eliminato.');
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->editing = false;
        $this->editingId = null;
        $this->resetValidation();
    }

    public function getEnabledShortcutsProperty(): Collection
    {
        $query = Shortcut::query()
            ->where('enabled', true);

        if (! $this->isLocalRequest()) {
            $query->where('local_only', false);
        }

        return $query->ordered()->get();
    }

    public function getEnabledWidgetsProperty(): Collection
    {
        return Widget::query()
            ->where('enabled', true)
            ->ordered()
            ->get();
    }

    public function getFilteredShortcutsProperty(): Collection
    {
        $query = Shortcut::query()->ordered();

        if (trim($this->shortcutSearch) !== '') {
            $search = trim($this->shortcutSearch);
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('url', 'like', "%{$search}%")
                    ->orWhere('icon', 'like', "%{$search}%")
                    ->orWhere('color', 'like', "%{$search}%");
            });
        }

        return $query->get();
    }

    public function shortcutIconColorDefaults(): array
    {
        $settings = AppSetting::current();
        $iconColors = is_array($settings?->shortcut_icon_colors) ? $settings->shortcut_icon_colors : [];

        return AppSetting::resolvedShortcutIconColors($iconColors);
    }

    private function isLocalRequest(): bool
    {
        $host = strtolower((string) request()->getHost());
        if ($host === 'localhost' || $host === '127.0.0.1' || $host === '::1') {
            return true;
        }

        if (Str::endsWith($host, ['.local', '.lan', '.home'])) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
        }

        return false;
    }

    public function getFilteredWidgetsProperty(): Collection
    {
        $query = Widget::query()->ordered();

        if (trim($this->widgetSearch) !== '') {
            $search = trim($this->widgetSearch);
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('key', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%")
                    ->orWhere('endpoint_url', 'like', "%{$search}%");
            });
        }

        return $query->get();
    }

    public function render()
    {
        $settings = AppSetting::current();

        return view('livewire.base-center-app', [
            'shortcutColors' => self::SHORTCUT_COLORS,
            'shortcutIcons' => self::SHORTCUT_ICONS,
            'enabledShortcuts' => $this->enabledShortcuts,
            'enabledWidgets' => $this->enabledWidgets,
            'filteredShortcuts' => $this->filteredShortcuts,
            'filteredWidgets' => $this->filteredWidgets,
            'isLocalRequest' => $this->isLocalRequest(),
            'showWidgetFilters' => $settings?->show_widget_filters ?? true,
        ])->layout('components.layouts.app', [
            'title' => 'Base Center',
            'heading' => 'Control Panel',
        ]);
    }
}
