<?php

namespace App\Livewire;

use App\Models\Shortcut;
use App\Models\Widget;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

class BaseCenterApp extends Component
{
    private const SHORTCUT_COLORS = ['slate', 'sky', 'blue', 'teal', 'emerald', 'lime', 'amber', 'orange', 'rose', 'violet'];

    private const SHORTCUT_ICONS = [
        'home',
        'server-stack',
        'cpu-chip',
        'shield-check',
        'squares-2x2',
        'chart-bar',
        'globe-alt',
        'wrench-screwdriver',
        'cloud',
        'bolt',
        'link',
    ];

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

        $nextOrder = ((int) Shortcut::query()->max('order')) + 10;

        $this->shortcutForm = [
            'title' => '',
            'url' => '',
            'icon' => 'link',
            'color' => 'slate',
            'order' => $nextOrder > 0 ? $nextOrder : 10,
            'enabled' => true,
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
        ];

        $this->resetValidation();
        $this->showModal = true;
    }

    public function saveShortcut(): void
    {
        $validated = $this->validate([
            'shortcutForm.title' => ['required', 'string', 'max:120'],
            'shortcutForm.url' => ['required', 'url:http,https', 'max:2048'],
            'shortcutForm.icon' => ['required', Rule::in(self::SHORTCUT_ICONS)],
            'shortcutForm.color' => ['nullable', Rule::in(self::SHORTCUT_COLORS)],
            'shortcutForm.order' => ['required', 'integer', 'min:0', 'max:100000'],
            'shortcutForm.enabled' => ['boolean'],
        ]);

        $payload = [
            'title' => $validated['shortcutForm']['title'],
            'url' => $validated['shortcutForm']['url'],
            'icon' => $validated['shortcutForm']['icon'],
            'color' => $validated['shortcutForm']['color'] ?: null,
            'order' => (int) $validated['shortcutForm']['order'],
            'enabled' => (bool) $validated['shortcutForm']['enabled'],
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

    public function deleteShortcut(int $shortcutId): void
    {
        Shortcut::query()->findOrFail($shortcutId)->delete();
        session()->flash('status', 'Shortcut eliminato.');
    }

    public function openCreateWidget(): void
    {
        $this->editing = false;
        $this->editingId = null;
        $this->modalType = 'widget';

        $nextOrder = ((int) Widget::query()->max('order')) + 10;

        $this->widgetForm = [
            'key' => '',
            'title' => '',
            'type' => 'json',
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
        return Shortcut::query()
            ->where('enabled', true)
            ->ordered()
            ->get();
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
        return view('livewire.base-center-app', [
            'shortcutColors' => self::SHORTCUT_COLORS,
            'shortcutIcons' => self::SHORTCUT_ICONS,
            'enabledShortcuts' => $this->enabledShortcuts,
            'enabledWidgets' => $this->enabledWidgets,
            'filteredShortcuts' => $this->filteredShortcuts,
            'filteredWidgets' => $this->filteredWidgets,
        ])->layout('components.layouts.app', [
            'title' => 'Base Center',
            'heading' => 'Control Panel',
        ]);
    }
}
