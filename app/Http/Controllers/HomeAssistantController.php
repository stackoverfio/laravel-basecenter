<?php

namespace App\Http\Controllers;

use App\Models\HomeAssistantConfig;
use App\Models\Widget;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HomeAssistantController extends Controller
{
    public function index(): View
    {
        $config = HomeAssistantConfig::current();
        $discovery = null;
        $haWidgets = Widget::query()
            ->where('type', 'ha_entity')
            ->get(['id', 'endpoint_url', 'enabled'])
            ->keyBy('endpoint_url');
        $customWidgets = Widget::query()
            ->where('type', 'ha_entity')
            ->ordered()
            ->get(['id', 'key', 'title', 'type', 'refresh_seconds', 'enabled', 'endpoint_url']);

        if ($config && $config->enabled) {
            $discovery = $this->discover($config);
        }

        return view('integrations.home-assistant', [
            'config' => $config,
            'discovery' => $discovery,
            'haWidgets' => $haWidgets,
            'customWidgets' => $customWidgets,
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'base_url' => ['required', 'url:http,https', 'max:2048'],
            'access_token' => ['nullable', 'string', 'max:400'],
            'enabled' => ['sometimes', 'boolean'],
        ]);

        $config = HomeAssistantConfig::current() ?? new HomeAssistantConfig();

        $token = trim((string) ($validated['access_token'] ?? ''));
        if ($token === '' && ! $config->exists) {
            return back()->withErrors(['access_token' => 'Il token API è obbligatorio per la prima configurazione.']);
        }

        $config->base_url = rtrim($validated['base_url'], '/');
        if ($token !== '') {
            $config->access_token = $token;
        }
        $config->enabled = $request->boolean('enabled', true);
        $config->save();

        return redirect()->route('integrations.home-assistant.index')->with('status', 'Configurazione Home Assistant salvata.');
    }

    public function toggleWidgetPreset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entity_id' => ['required', 'string', 'max:180'],
            'title' => ['required', 'string', 'max:120'],
            'refresh_seconds' => ['nullable', 'integer', 'min:5', 'max:3600'],
        ]);

        $existing = Widget::query()
            ->where('type', 'ha_entity')
            ->where('endpoint_url', $validated['entity_id'])
            ->first();

        if ($existing) {
            $existing->update(['enabled' => ! $existing->enabled]);

            $label = $existing->enabled ? 'attivato' : 'disattivato';

            return back()->with('status', "Widget '{$existing->title}' {$label}.");
        }

        $baseKey = Str::of($validated['entity_id'])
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
            'title' => $validated['title'],
            'type' => 'ha_entity',
            'endpoint_url' => $validated['entity_id'],
            'refresh_seconds' => (int) ($validated['refresh_seconds'] ?? 15),
            'order' => $maxOrder + 10,
            'enabled' => true,
        ]);

        return back()->with('status', "Widget '{$validated['title']}' aggiunto a Base.");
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
                    'is_numeric' => is_numeric($entity['state'] ?? null),
                    'capabilities' => $this->resolveCapabilities($domain, $attributes),
                ];
            });

            $domains = $entities
                ->groupBy('domain')
                ->map(fn (Collection $items, string $domain) => ['domain' => $domain, 'count' => $items->count()])
                ->sortByDesc('count')
                ->values();

            $integrableDomains = ['sensor', 'binary_sensor', 'switch', 'light', 'climate', 'cover', 'fan', 'person', 'device_tracker'];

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
                // Ping frame: reply with pong.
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
        $maskBit = 0x80; // Client frames must be masked.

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

        return [
            'controllable' => false,
            'supports_dimmer' => false,
            'supports_color' => false,
        ];
    }

}
