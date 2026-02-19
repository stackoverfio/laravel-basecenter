<?php

namespace App\Livewire;

use App\Models\AppSetting;
use App\Models\HomeAssistantConfig;
use App\Models\Shortcut;
use Livewire\Component;

class SettingsPage extends Component
{
    private const SHORTCUT_COLORS = AppSetting::SHORTCUT_COLORS;

    private const SHORTCUT_ICONS = AppSetting::SHORTCUT_ICONS;

    public array $configForm = [
        'base_url' => '',
        'access_token' => '',
        'enabled' => true,
    ];

    public array $shortcutIconColorForm = [];

    public array $uiForm = [
        'show_widget_filters' => true,
    ];

    public ?string $lastCheckedAt = null;

    public ?string $lastError = null;

    public bool $hasSavedToken = false;

    public function mount(): void
    {
        $this->loadConfig();
    }

    public function saveConfig(): void
    {
        $validated = $this->validate([
            'configForm.base_url' => ['required', 'url:http,https', 'max:2048'],
            'configForm.access_token' => ['nullable', 'string', 'max:400'],
            'configForm.enabled' => ['boolean'],
        ]);

        $config = HomeAssistantConfig::current() ?? new HomeAssistantConfig();

        $token = trim((string) ($validated['configForm']['access_token'] ?? ''));
        if ($token === '' && ! $config->exists) {
            $this->addError('configForm.access_token', 'Il token API è obbligatorio per la prima configurazione.');

            return;
        }

        $config->base_url = rtrim((string) $validated['configForm']['base_url'], '/');
        if ($token !== '') {
            $config->access_token = $token;
        }
        $config->enabled = (bool) $validated['configForm']['enabled'];
        $config->save();

        $this->configForm['access_token'] = '';
        $this->loadConfig();

        session()->flash('status', 'Impostazioni Home Assistant salvate.');
    }

    public function saveShortcutIconColors(): void
    {
        foreach (self::SHORTCUT_ICONS as $icon) {
            $this->validate([
                "shortcutIconColorForm.{$icon}" => ['nullable', 'string', 'max:30'],
            ]);
        }

        $payload = AppSetting::resolvedShortcutIconColors($this->shortcutIconColorForm);

        $settings = AppSetting::current() ?? new AppSetting();
        $settings->shortcut_icon_colors = $payload;
        $settings->save();
        $this->syncExistingShortcutsColors($payload);

        session()->flash('status', 'Colori predefiniti per icona salvati.');
    }

    public function setShortcutIconColor(string $icon, string $color): void
    {
        if (! in_array($icon, self::SHORTCUT_ICONS, true) || ! in_array($color, self::SHORTCUT_COLORS, true)) {
            return;
        }

        $this->shortcutIconColorForm[$icon] = $color;
        $this->saveShortcutIconColors();
    }

    public function saveUiOptions(): void
    {
        $validated = $this->validate([
            'uiForm.show_widget_filters' => ['boolean'],
        ]);

        $settings = AppSetting::current() ?? new AppSetting();
        $settings->show_widget_filters = (bool) ($validated['uiForm']['show_widget_filters'] ?? true);
        $settings->save();

        session()->flash('status', 'Preferenze UI salvate.');
    }

    public function toggleWidgetFilters(): void
    {
        $this->uiForm['show_widget_filters'] = ! (bool) ($this->uiForm['show_widget_filters'] ?? true);
        $this->saveUiOptions();
    }

    public function toggleConfigEnabled(): void
    {
        $this->configForm['enabled'] = ! (bool) ($this->configForm['enabled'] ?? true);
    }

    private function syncExistingShortcutsColors(array $iconColorMap): void
    {
        foreach ($iconColorMap as $icon => $color) {
            Shortcut::query()
                ->where('icon', $icon)
                ->update(['color' => $color]);
        }
    }

    public function render()
    {
        return view('livewire.settings-page', [
            'shortcutIcons' => self::SHORTCUT_ICONS,
            'shortcutColors' => self::SHORTCUT_COLORS,
        ])->layout('components.layouts.app', [
            'title' => 'Base Center - Impostazioni',
            'heading' => 'Impostazioni',
        ]);
    }

    private function loadConfig(): void
    {
        $settings = AppSetting::current();
        $iconColors = is_array($settings?->shortcut_icon_colors) ? $settings->shortcut_icon_colors : [];
        $resolvedIconColors = AppSetting::resolvedShortcutIconColors($iconColors);
        $this->shortcutIconColorForm = [];
        foreach (self::SHORTCUT_ICONS as $icon) {
            $this->shortcutIconColorForm[$icon] = $resolvedIconColors[$icon] ?? 'slate';
        }
        $this->uiForm['show_widget_filters'] = $settings?->show_widget_filters ?? true;

        $config = HomeAssistantConfig::current();

        if (! $config) {
            $this->configForm = [
                'base_url' => '',
                'access_token' => '',
                'enabled' => true,
            ];
            $this->hasSavedToken = false;
            $this->lastCheckedAt = null;
            $this->lastError = null;

            return;
        }

        $this->configForm['base_url'] = (string) $config->base_url;
        $this->configForm['enabled'] = (bool) $config->enabled;
        $this->configForm['access_token'] = '';
        $this->hasSavedToken = trim((string) ($config->access_token ?? '')) !== '';
        $this->lastCheckedAt = $config->last_checked_at?->format('H:i:s');
        $this->lastError = $config->last_error;
    }
}
