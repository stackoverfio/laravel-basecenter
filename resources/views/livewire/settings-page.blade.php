<div class="section-stack">
    <section class="glass-panel sm:p-5">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="text-main text-base font-semibold">Home Assistant API</h2>
            @if ($lastCheckedAt)
                <p class="muted-text text-xs">Ultimo check: {{ $lastCheckedAt }}</p>
            @endif
        </div>

        <form wire:submit="saveConfig" class="grid grid-cols-1 gap-3 md:grid-cols-6">
            <label class="md:col-span-3">
                <span class="muted-text mb-1 block text-xs font-medium">Base URL</span>
                <input type="url" required class="input" placeholder="https://homeassistant.local:8123" wire:model="configForm.base_url" />
                @error('configForm.base_url') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
            </label>

            <label class="md:col-span-2">
                <span class="muted-text mb-1 block text-xs font-medium">Long-Lived Access Token</span>
                <input type="password" class="input" placeholder="Lascia vuoto per mantenere quello attuale" wire:model="configForm.access_token" />
                @error('configForm.access_token') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
            </label>

            <label class="check-field">
                <input type="checkbox" class="h-4 w-4 rounded border-slate-400 bg-slate-100 dark:border-slate-600 dark:bg-slate-800" wire:model="configForm.enabled" />
                Attiva
            </label>

            <button class="btn-primary md:col-span-6" type="submit">Salva impostazioni</button>
        </form>

        @if ($lastError)
            <p class="mt-3 text-xs text-rose-700 dark:text-rose-300">Errore ultimo check: {{ $lastError }}</p>
        @endif
    </section>

    <section class="glass-panel sm:p-5">
        <h3 class="text-main text-sm font-semibold">Integrazione</h3>
        <p class="muted-text mt-2 text-sm">
            Dopo aver salvato la configurazione API, usa la sezione
            <a class="underline" href="{{ route('integrations.home-assistant.index') }}">Home Assistant</a>
            per scegliere le entita da aggiungere alla dashboard.
        </p>
    </section>
</div>
