<?php

namespace App\Livewire;

use App\Models\HomeAssistantConfig;
use Livewire\Component;

class SettingsPage extends Component
{
    public array $configForm = [
        'base_url' => '',
        'access_token' => '',
        'enabled' => true,
    ];

    public ?string $lastCheckedAt = null;

    public ?string $lastError = null;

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

    public function render()
    {
        return view('livewire.settings-page')->layout('components.layouts.app', [
            'title' => 'Base Center - Impostazioni',
            'heading' => 'Impostazioni',
        ]);
    }

    private function loadConfig(): void
    {
        $config = HomeAssistantConfig::current();

        if (! $config) {
            $this->configForm = [
                'base_url' => '',
                'access_token' => '',
                'enabled' => true,
            ];
            $this->lastCheckedAt = null;
            $this->lastError = null;

            return;
        }

        $this->configForm['base_url'] = (string) $config->base_url;
        $this->configForm['enabled'] = (bool) $config->enabled;
        $this->configForm['access_token'] = '';
        $this->lastCheckedAt = $config->last_checked_at?->format('H:i:s');
        $this->lastError = $config->last_error;
    }
}
