<?php

namespace App\Livewire;

use App\Models\HomeAssistantConfig;
use App\Models\Widget;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Component;

class HomeAssistantEditor extends Component
{
    public bool $embedded = false;

    public ?array $discovery = null;

    public bool $hasConfig = false;

    public bool $configEnabled = false;

    public ?string $lastCheckedAt = null;

    public ?string $lastError = null;

    public function mount(bool $embedded = false): void
    {
        $this->embedded = $embedded;
        $this->refreshDiscovery();
    }

    public function refreshDiscovery(): void
    {
        $config = HomeAssistantConfig::current();

        $this->hasConfig = (bool) $config;
        $this->configEnabled = (bool) ($config?->enabled);
        $this->lastCheckedAt = $config?->last_checked_at?->format('H:i:s');
        $this->lastError = $config?->last_error;

        if (! $config || ! $config->enabled) {
            $this->discovery = null;

            return;
        }

        $this->discovery = $this->discover($config);

        $freshConfig = HomeAssistantConfig::current();
        $this->lastCheckedAt = $freshConfig?->last_checked_at?->format('H:i:s');
        $this->lastError = $freshConfig?->last_error;
    }

    public function toggleWidgetPreset(string $entityId, int $refreshSeconds = 15): void
    {
        $entityId = trim($entityId);
        if ($entityId === '') {
            session()->flash('status', 'Dati entita non validi.');
            return;
        }

        $title = collect((array) data_get($this->discovery, 'integrable_entities', []))
            ->firstWhere('entity_id', $entityId)['friendly_name'] ?? $entityId;
        $title = trim((string) $title);
        if ($title === '' || strcasecmp($title, $entityId) === 0) {
            $title = $this->formatEntityLabel($entityId);
        }

        $existing = Widget::query()
            ->where('type', 'ha_entity')
            ->where('endpoint_url', $entityId)
            ->first();

        if ($existing) {
            $removedTitle = $existing->title;
            $existing->delete();
            session()->flash('status', "Widget '{$removedTitle}' rimosso da Base.");

            return;
        }

        $baseKey = Str::of($entityId)
            ->replace('.', '_')
            ->replace('-', '_')
            ->lower()
            ->toString();

        $key = $baseKey;
        $suffix = 2;

        while (Widget::query()->where('key', $key)->exists()) {
            $key = "{$baseKey}_{$suffix}";
            $suffix++;
        }

        $maxOrder = (int) Widget::query()->max('order');

        Widget::query()->create([
            'key' => $key,
            'title' => $title,
            'type' => 'ha_entity',
            'endpoint_url' => $entityId,
            'refresh_seconds' => max(5, min(3600, $refreshSeconds)),
            'order' => $maxOrder + 10,
            'enabled' => true,
        ]);

        session()->flash('status', "Widget '{$title}' aggiunto a Base.");
    }

    private function formatEntityLabel(string $entityId): string
    {
        $suffix = Str::contains($entityId, '.')
            ? Str::after($entityId, '.')
            : $entityId;

        return Str::of($suffix)
            ->replace(['.', '_', '-'], ' ')
            ->squish()
            ->title()
            ->toString();
    }

    public function toggleEnvWidgetPreset(string $temperatureEntityId, string $humidityEntityId, int $refreshSeconds = 20): void
    {
        $temperatureEntityId = trim($temperatureEntityId);
        $humidityEntityId = trim($humidityEntityId);
        if ($temperatureEntityId === '' || $humidityEntityId === '') {
            session()->flash('status', 'Dati widget combinato non validi.');

            return;
        }

        $endpoint = $temperatureEntityId.'|'.$humidityEntityId;
        $deviceName = collect((array) data_get($this->discovery, 'integrable_entities', []))
            ->firstWhere('entity_id', $temperatureEntityId)['device_name'] ?? '';
        $title = trim((string) $deviceName) !== '' ? trim((string) $deviceName) : 'Ambiente';

        $existing = Widget::query()
            ->where('type', 'ha_env_combo')
            ->where('endpoint_url', $endpoint)
            ->first();

        if ($existing) {
            $removedTitle = $existing->title;
            $existing->delete();
            session()->flash('status', "Widget '{$removedTitle}' rimosso da Base.");

            return;
        }

        $baseKey = Str::of((string) $deviceName)
            ->replace('.', '_')
            ->replace('-', '_')
            ->replace(' ', '_')
            ->lower()
            ->toString();
        $baseKey = $baseKey !== '' ? "{$baseKey}_clima" : 'env_combo';

        $key = $baseKey;
        $suffix = 2;
        while (Widget::query()->where('key', $key)->exists()) {
            $key = "{$baseKey}_{$suffix}";
            $suffix++;
        }

        $maxOrder = (int) Widget::query()->max('order');

        Widget::query()->create([
            'key' => $key,
            'title' => $title,
            'type' => 'ha_env_combo',
            'endpoint_url' => $endpoint,
            'refresh_seconds' => max(5, min(3600, $refreshSeconds)),
            'order' => $maxOrder + 10,
            'enabled' => true,
        ]);

        session()->flash('status', "Widget '{$title}' aggiunto a Base.");
    }

    public function togglePiHoleWidgetPreset(
        string $adsBlockedTodayEntityId,
        string $adsPercentTodayEntityId,
        string $queriesTodayEntityId,
        string $queriesCachedEntityId,
        string $domainsBlockedEntityId,
        int $refreshSeconds = 30
    ): void {
        $entities = [
            trim($adsBlockedTodayEntityId),
            trim($adsPercentTodayEntityId),
            trim($queriesTodayEntityId),
            trim($queriesCachedEntityId),
            trim($domainsBlockedEntityId),
        ];

        if (collect($entities)->contains(fn ($item) => $item === '')) {
            session()->flash('status', 'Dati widget Pi-hole non validi.');
            return;
        }

        $endpoint = implode('|', $entities);
        $deviceName = collect((array) data_get($this->discovery, 'integrable_entities', []))
            ->firstWhere('entity_id', $adsBlockedTodayEntityId)['device_name'] ?? '';
        $title = trim((string) $deviceName) !== '' ? trim((string) $deviceName).' Pi-hole' : 'Pi-hole';

        $existing = Widget::query()
            ->where('type', 'ha_pihole_combo')
            ->where('endpoint_url', $endpoint)
            ->first();

        if ($existing) {
            $removedTitle = $existing->title;
            $existing->delete();
            session()->flash('status', "Widget '{$removedTitle}' rimosso da Base.");

            return;
        }

        $baseKey = Str::of((string) $deviceName)
            ->replace('.', '_')
            ->replace('-', '_')
            ->replace(' ', '_')
            ->lower()
            ->toString();
        $baseKey = $baseKey !== '' ? "{$baseKey}_pihole" : 'pihole_combo';

        $key = $baseKey;
        $suffix = 2;
        while (Widget::query()->where('key', $key)->exists()) {
            $key = "{$baseKey}_{$suffix}";
            $suffix++;
        }

        $maxOrder = (int) Widget::query()->max('order');

        Widget::query()->create([
            'key' => $key,
            'title' => $title,
            'type' => 'ha_pihole_combo',
            'endpoint_url' => $endpoint,
            'refresh_seconds' => max(5, min(3600, $refreshSeconds)),
            'order' => $maxOrder + 10,
            'enabled' => true,
        ]);

        session()->flash('status', "Widget '{$title}' aggiunto a Base.");
    }

    public function toggleSpeedtestWidgetPreset(
        string $downloadEntityId,
        string $uploadEntityId,
        string $pingEntityId,
        int $refreshSeconds = 60
    ): void {
        $entities = [
            trim($downloadEntityId),
            trim($uploadEntityId),
            trim($pingEntityId),
        ];

        if (collect($entities)->contains(fn ($item) => $item === '')) {
            session()->flash('status', 'Dati widget Speedtest non validi.');
            return;
        }

        $endpoint = implode('|', $entities);
        $deviceName = collect((array) data_get($this->discovery, 'integrable_entities', []))
            ->firstWhere('entity_id', $downloadEntityId)['device_name'] ?? '';
        $title = trim((string) $deviceName) !== '' ? trim((string) $deviceName).' Speedtest' : 'Speedtest';

        $existing = Widget::query()
            ->where('type', 'ha_speedtest_combo')
            ->where('endpoint_url', $endpoint)
            ->first();

        if ($existing) {
            $removedTitle = $existing->title;
            $existing->delete();
            session()->flash('status', "Widget '{$removedTitle}' rimosso da Base.");

            return;
        }

        $baseKey = Str::of((string) $deviceName)
            ->replace('.', '_')
            ->replace('-', '_')
            ->replace(' ', '_')
            ->lower()
            ->toString();
        $baseKey = $baseKey !== '' ? "{$baseKey}_speedtest" : 'speedtest_combo';

        $key = $baseKey;
        $suffix = 2;
        while (Widget::query()->where('key', $key)->exists()) {
            $key = "{$baseKey}_{$suffix}";
            $suffix++;
        }

        $maxOrder = (int) Widget::query()->max('order');

        Widget::query()->create([
            'key' => $key,
            'title' => $title,
            'type' => 'ha_speedtest_combo',
            'endpoint_url' => $endpoint,
            'refresh_seconds' => max(5, min(3600, $refreshSeconds)),
            'order' => $maxOrder + 10,
            'enabled' => true,
        ]);

        session()->flash('status', "Widget '{$title}' aggiunto a Base.");
    }

    public function render()
    {
        $customWidgets = Widget::query()
            ->whereIn('type', ['ha_entity', 'ha_env_combo', 'ha_pihole_combo', 'ha_speedtest_combo'])
            ->ordered()
            ->get(['id', 'key', 'title', 'type', 'refresh_seconds', 'enabled', 'endpoint_url']);

        $haWidgets = Widget::query()
            ->where('type', 'ha_entity')
            ->get(['id', 'endpoint_url', 'enabled'])
            ->keyBy('endpoint_url');

        $haEnvWidgets = Widget::query()
            ->where('type', 'ha_env_combo')
            ->get(['id', 'endpoint_url', 'enabled'])
            ->keyBy('endpoint_url');

        $haPiHoleWidgets = Widget::query()
            ->where('type', 'ha_pihole_combo')
            ->get(['id', 'endpoint_url', 'enabled'])
            ->keyBy('endpoint_url');

        $haSpeedtestWidgets = Widget::query()
            ->where('type', 'ha_speedtest_combo')
            ->get(['id', 'endpoint_url', 'enabled'])
            ->keyBy('endpoint_url');

        $view = view('livewire.home-assistant-editor', [
            'customWidgets' => $customWidgets,
            'haWidgets' => $haWidgets,
            'haEnvWidgets' => $haEnvWidgets,
            'haPiHoleWidgets' => $haPiHoleWidgets,
            'haSpeedtestWidgets' => $haSpeedtestWidgets,
        ]);

        if ($this->embedded) {
            return $view;
        }

        return $view->layout('components.layouts.app', [
            'title' => 'Base Center - Home Assistant',
            'heading' => 'Integrazione Home Assistant',
        ]);
    }

    private function discover(HomeAssistantConfig $config): array
    {
        try {
            $client = Http::timeout(8)
                ->acceptJson()
                ->withToken($config->access_token)
                ->baseUrl($config->base_url);

            $configResponse = $client->get('/api/config');
            $statesResponse = $client->get('/api/states');

            if (! $configResponse->successful() || ! $statesResponse->successful()) {
                $config->forceFill([
                    'last_checked_at' => now(),
                    'last_error' => 'Connessione fallita: controlla URL e token API.',
                ])->save();

                return [
                    'ok' => false,
                    'error' => 'Connessione fallita: controlla URL e token API.',
                ];
            }

            $states = collect($statesResponse->json())
                ->filter(fn ($item) => is_array($item) && isset($item['entity_id']))
                ->values();

            $registry = $this->fetchRegistryMappings($config);

            $entities = $states->map(function (array $entity) use ($registry): array {
                $entityId = (string) $entity['entity_id'];
                $domain = Str::before($entityId, '.');
                $attributes = (array) data_get($entity, 'attributes', []);
                $friendly = data_get($entity, 'attributes.friendly_name') ?: $entityId;
                $deviceId = (string) ($registry['entity_to_device'][$entityId] ?? '');
                $deviceName = (string) ($registry['device_names'][$deviceId] ?? 'Senza dispositivo');

                return [
                    'entity_id' => $entityId,
                    'domain' => $domain,
                    'friendly_name' => $friendly,
                    'device_name' => $deviceName,
                    'device_key' => Str::of($deviceName)->lower()->replace(' ', '_')->replace('-', '_')->toString(),
                    'state' => (string) ($entity['state'] ?? 'unknown'),
                    'unit' => (string) data_get($attributes, 'unit_of_measurement', ''),
                    'device_class' => (string) data_get($attributes, 'device_class', ''),
                    'is_numeric' => is_numeric($entity['state'] ?? null),
                    'capabilities' => $this->resolveCapabilities($domain, $attributes),
                ];
            });

            $domains = $entities
                ->groupBy('domain')
                ->map(fn (Collection $items, string $domain) => ['domain' => $domain, 'count' => $items->count()])
                ->sortByDesc('count')
                ->values();

            $integrableDomains = ['sensor', 'binary_sensor', 'switch', 'light', 'climate', 'cover', 'fan', 'person', 'device_tracker', 'scene'];

            $integrableEntities = $entities
                ->whereIn('domain', $integrableDomains)
                ->sortBy([
                    ['domain', 'asc'],
                    ['friendly_name', 'asc'],
                ])
                ->values();

            $statEntities = $entities
                ->filter(fn (array $item) => $item['domain'] === 'sensor' && $item['is_numeric'])
                ->sortBy('friendly_name')
                ->values();

            $suggestions = $integrableEntities->take(12)->map(function (array $item): array {
                return [
                    'entity_id' => $item['entity_id'],
                    'widget_key' => Str::of($item['entity_id'])->replace('.', '_')->replace('-', '_')->lower()->toString(),
                    'widget_title' => $item['friendly_name'],
                    'widget_type' => 'ha_entity',
                    'endpoint_url' => $item['entity_id'],
                    'refresh_seconds' => 15,
                ];
            })->values();

            $config->forceFill([
                'last_checked_at' => now(),
                'last_error' => null,
            ])->save();

            return [
                'ok' => true,
                'config' => $configResponse->json(),
                'total_entities' => $entities->count(),
                'domains' => $domains,
                'integrable_entities' => $integrableEntities,
                'stat_entities' => $statEntities,
                'suggestions' => $suggestions,
            ];
        } catch (\Throwable $exception) {
            report($exception);

            $config->forceFill([
                'last_checked_at' => now(),
                'last_error' => $exception->getMessage(),
            ])->save();

            return [
                'ok' => false,
                'error' => 'Errore durante la connessione: '.$exception->getMessage(),
            ];
        }
    }

    private function fetchRegistryMappings(HomeAssistantConfig $config): array
    {
        $socket = null;

        try {
            $socket = $this->openHomeAssistantWebSocket($config);

            $hello = $this->wsReadJson($socket);
            if (($hello['type'] ?? null) !== 'auth_required') {
                throw new \RuntimeException('WebSocket HA: auth_required non ricevuto.');
            }

            $this->wsWriteJson($socket, [
                'type' => 'auth',
                'access_token' => (string) $config->access_token,
            ]);

            $auth = $this->wsReadJson($socket);
            if (($auth['type'] ?? null) !== 'auth_ok') {
                throw new \RuntimeException('WebSocket HA: autenticazione non riuscita.');
            }

            $deviceRegistry = $this->wsCommand($socket, 1, 'config/device_registry/list');
            $entityRegistry = $this->wsCommand($socket, 2, 'config/entity_registry/list');

            if (! is_array($deviceRegistry) || ! is_array($entityRegistry)) {
                throw new \RuntimeException('WebSocket HA: registry non disponibile.');
            }

            $deviceNames = collect($deviceRegistry)
                ->filter(fn ($item) => is_array($item) && isset($item['id']))
                ->mapWithKeys(function (array $device): array {
                    $id = (string) ($device['id'] ?? '');
                    if ($id === '') {
                        return [];
                    }

                    $name = (string) (
                        $device['name_by_user']
                        ?? $device['name']
                        ?? $device['model']
                        ?? $device['manufacturer']
                        ?? $id
                    );

                    return [$id => $name];
                })
                ->all();

            $entityToDevice = collect($entityRegistry)
                ->filter(fn ($item) => is_array($item) && isset($item['entity_id']))
                ->mapWithKeys(function (array $entity): array {
                    $entityId = (string) ($entity['entity_id'] ?? '');
                    $deviceId = (string) ($entity['device_id'] ?? '');
                    if ($entityId === '' || $deviceId === '') {
                        return [];
                    }

                    return [$entityId => $deviceId];
                })
                ->all();

            return [
                'entity_to_device' => $entityToDevice,
                'device_names' => $deviceNames,
            ];
        } finally {
            if (is_resource($socket)) {
                @fclose($socket);
            }
        }
    }

    private function wsCommand($socket, int $id, string $type): array
    {
        $this->wsWriteJson($socket, [
            'id' => $id,
            'type' => $type,
        ]);

        while (true) {
            $message = $this->wsReadJson($socket);
            if (($message['type'] ?? null) !== 'result' || (int) ($message['id'] ?? 0) !== $id) {
                continue;
            }

            if (($message['success'] ?? false) !== true) {
                return [];
            }

            return (array) ($message['result'] ?? []);
        }
    }

    private function openHomeAssistantWebSocket(HomeAssistantConfig $config)
    {
        $base = parse_url((string) $config->base_url);
        $scheme = ($base['scheme'] ?? 'http') === 'https' ? 'wss' : 'ws';
        $host = (string) ($base['host'] ?? '');
        $port = isset($base['port']) ? (int) $base['port'] : ($scheme === 'wss' ? 443 : 80);
        $path = '/api/websocket';

        if ($host === '') {
            throw new \RuntimeException('Host Home Assistant non valido.');
        }

        $transport = $scheme === 'wss' ? 'ssl' : 'tcp';
        $remote = sprintf('%s://%s:%d', $transport, $host, $port);
        $timeout = 8;

        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'SNI_enabled' => true,
                'peer_name' => $host,
            ],
        ]);

        $socket = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        if (! is_resource($socket)) {
            throw new \RuntimeException("Connessione websocket fallita: {$errstr} ({$errno})");
        }

        stream_set_timeout($socket, $timeout);

        $key = base64_encode(random_bytes(16));
        $request = "GET {$path} HTTP/1.1\r\n"
            ."Host: {$host}:{$port}\r\n"
            ."Upgrade: websocket\r\n"
            ."Connection: Upgrade\r\n"
            ."Sec-WebSocket-Key: {$key}\r\n"
            ."Sec-WebSocket-Version: 13\r\n\r\n";

        fwrite($socket, $request);

        $response = '';
        while (! str_contains($response, "\r\n\r\n")) {
            $chunk = fgets($socket);
            if ($chunk === false) {
                break;
            }
            $response .= $chunk;
        }

        if (! str_contains($response, ' 101 ')) {
            throw new \RuntimeException('Handshake websocket Home Assistant non riuscito.');
        }

        return $socket;
    }

    private function wsWriteJson($socket, array $payload): void
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new \RuntimeException('Errore serializzazione websocket payload.');
        }

        $frame = $this->wsEncodeFrame($json);
        fwrite($socket, $frame);
    }

    private function wsReadJson($socket): array
    {
        while (true) {
            $frame = $this->wsReadFrame($socket);
            $opcode = (int) ($frame['opcode'] ?? 1);

            if ($opcode === 0x9) {
                fwrite($socket, $this->wsEncodeFrame((string) ($frame['payload'] ?? ''), 0xA));
                continue;
            }

            if ($opcode === 0x8) {
                throw new \RuntimeException('WebSocket chiuso da Home Assistant.');
            }

            $decoded = json_decode((string) ($frame['payload'] ?? ''), true);
            if (! is_array($decoded)) {
                continue;
            }

            return $decoded;
        }
    }

    private function wsReadFrame($socket): array
    {
        $header = $this->wsReadExact($socket, 2);
        $byte1 = ord($header[0]);
        $byte2 = ord($header[1]);

        $opcode = $byte1 & 0x0F;
        $masked = ($byte2 & 0x80) === 0x80;
        $length = $byte2 & 0x7F;

        if ($length === 126) {
            $extended = $this->wsReadExact($socket, 2);
            $length = unpack('n', $extended)[1];
        } elseif ($length === 127) {
            $extended = $this->wsReadExact($socket, 8);
            $parts = unpack('N2', $extended);
            $length = ($parts[1] << 32) + $parts[2];
        }

        $mask = $masked ? $this->wsReadExact($socket, 4) : '';
        $payload = $length > 0 ? $this->wsReadExact($socket, $length) : '';

        if ($masked) {
            $unmasked = '';
            for ($i = 0; $i < strlen($payload); $i++) {
                $unmasked .= $payload[$i] ^ $mask[$i % 4];
            }
            $payload = $unmasked;
        }

        return [
            'opcode' => $opcode,
            'payload' => $payload,
        ];
    }

    private function wsEncodeFrame(string $payload, int $opcode = 0x1): string
    {
        $length = strlen($payload);
        $firstByte = 0x80 | ($opcode & 0x0F);
        $maskBit = 0x80;

        if ($length < 126) {
            $header = chr($firstByte).chr($maskBit | $length);
        } elseif ($length <= 0xFFFF) {
            $header = chr($firstByte).chr($maskBit | 126).pack('n', $length);
        } else {
            $header = chr($firstByte).chr($maskBit | 127).pack('NN', 0, $length);
        }

        $mask = random_bytes(4);
        $maskedPayload = '';
        for ($i = 0; $i < $length; $i++) {
            $maskedPayload .= $payload[$i] ^ $mask[$i % 4];
        }

        return $header.$mask.$maskedPayload;
    }

    private function wsReadExact($socket, int $length): string
    {
        $buffer = '';
        while (strlen($buffer) < $length) {
            $chunk = fread($socket, $length - strlen($buffer));
            if ($chunk === false || $chunk === '') {
                $meta = stream_get_meta_data($socket);
                if (($meta['timed_out'] ?? false) === true) {
                    throw new \RuntimeException('Timeout lettura websocket Home Assistant.');
                }
                throw new \RuntimeException('Lettura websocket Home Assistant interrotta.');
            }
            $buffer .= $chunk;
        }

        return $buffer;
    }

    private function resolveCapabilities(string $domain, array $attributes): array
    {
        $supportedModes = collect(data_get($attributes, 'supported_color_modes', []))
            ->map(fn ($mode) => (string) $mode)
            ->filter()
            ->values()
            ->all();

        $colorMode = (string) data_get($attributes, 'color_mode', '');
        if ($colorMode !== '' && ! in_array($colorMode, $supportedModes, true)) {
            $supportedModes[] = $colorMode;
        }

        if ($domain === 'light') {
            $brightnessModes = ['brightness', 'color_temp', 'hs', 'xy', 'rgb', 'rgbw', 'rgbww', 'white'];
            $colorModes = ['hs', 'xy', 'rgb', 'rgbw', 'rgbww'];
            $supportsDimmer = collect($supportedModes)->contains(fn ($mode) => in_array($mode, $brightnessModes, true));
            $supportsColor = collect($supportedModes)->contains(fn ($mode) => in_array($mode, $colorModes, true));
            $supportsOnOff = in_array('onoff', $supportedModes, true) || $supportsDimmer || $supportsColor;

            return [
                'controllable' => $supportsOnOff,
                'supports_dimmer' => $supportsDimmer,
                'supports_color' => $supportsColor,
            ];
        }

        if ($domain === 'switch') {
            return [
                'controllable' => true,
                'supports_dimmer' => false,
                'supports_color' => false,
            ];
        }

        if ($domain === 'scene') {
            return [
                'controllable' => true,
                'supports_dimmer' => false,
                'supports_color' => false,
            ];
        }

        return [
            'controllable' => false,
            'supports_dimmer' => false,
            'supports_color' => false,
        ];
    }
}
