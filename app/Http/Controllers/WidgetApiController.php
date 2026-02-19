<?php

namespace App\Http\Controllers;

use App\Models\HomeAssistantConfig;
use App\Models\Widget;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class WidgetApiController extends Controller
{
    public function index(): JsonResponse
    {
        $widgets = Widget::query()
            ->where('enabled', true)
            ->ordered()
            ->get(['id', 'key', 'title', 'type', 'refresh_seconds', 'order']);

        return response()->json([
            'data' => $widgets,
        ]);
    }

    public function data(Widget $widget): JsonResponse
    {
        if (! $widget->enabled) {
            return response()->json([
                'status' => 'offline',
                'message' => 'Widget disabilitato',
            ], 404);
        }

        return match ($widget->type) {
            'json' => $this->fromJsonEndpoint($widget),
            'ha_entity' => $this->fromHomeAssistantEntity($widget),
            'ha_env_combo' => $this->fromHomeAssistantEnvCombo($widget),
            'ha_pihole_combo' => $this->fromHomeAssistantPiHoleCombo($widget),
            'ha_speedtest_combo' => $this->fromHomeAssistantSpeedtestCombo($widget),
            default => response()->json([
                'status' => 'error',
                'message' => 'Tipo widget non supportato',
            ], 422),
        };
    }

    public function action(Widget $widget): JsonResponse
    {
        if (! $widget->enabled || $widget->type !== 'ha_entity') {
            return response()->json([
                'status' => 'error',
                'message' => 'Azione non disponibile per questo widget.',
            ], 422);
        }

        $entityId = trim((string) $widget->endpoint_url);
        $domain = Str::before($entityId, '.');

        $payload = request()->validate([
            'action' => ['required', 'string', 'max:40'],
            'value' => ['nullable'],
        ]);

        return match ($domain) {
            'switch' => $this->performSwitchAction($entityId, (string) $payload['action']),
            'light' => $this->performLightAction($entityId, (string) $payload['action'], $payload['value'] ?? null),
            'scene' => $this->performSceneAction($entityId, (string) $payload['action']),
            default => response()->json([
                'status' => 'error',
                'message' => 'Nessuna azione supportata per questo dominio.',
            ], 422),
        };
    }

    private function fromJsonEndpoint(Widget $widget): JsonResponse
    {
        if (! $widget->endpoint_url) {
            return response()->json([
                'status' => 'error',
                'message' => 'endpoint_url mancante',
            ], 422);
        }

        try {
            $response = Http::timeout(5)
                ->acceptJson()
                ->get($widget->endpoint_url);

            if (! $response->successful()) {
                return response()->json([
                    'status' => 'offline',
                    'message' => 'Endpoint non raggiungibile',
                    'http_status' => $response->status(),
                ], 503);
            }

            return response()->json([
                'status' => 'ok',
                'value' => $response->json(),
                'checked_at' => now()->toIso8601String(),
            ]);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'offline',
                'message' => 'Errore di connessione',
                'error' => $exception->getMessage(),
            ], 503);
        }
    }

    private function fromHomeAssistantEntity(Widget $widget): JsonResponse
    {
        $entityId = trim((string) $widget->endpoint_url);

        if ($entityId === '') {
            return response()->json([
                'status' => 'pending',
                'message' => 'Configura endpoint_url con entity_id (es. sensor.temperature).',
            ], 422);
        }

        $config = HomeAssistantConfig::current();

        if (! $config || ! $config->enabled) {
            return response()->json([
                'status' => 'pending',
                'message' => 'Home Assistant non configurato.',
                'entity_id' => $entityId,
            ], 422);
        }

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->withToken($config->access_token)
                ->baseUrl($config->base_url)
                ->get('/api/states/'.$entityId);

            if (! $response->successful()) {
                return response()->json([
                    'status' => 'offline',
                    'message' => 'Entita Home Assistant non raggiungibile.',
                    'entity_id' => $entityId,
                    'http_status' => $response->status(),
                ], 503);
            }

            $payload = $response->json();
            $entity = $payload['entity_id'] ?? $entityId;
            $attributes = data_get($payload, 'attributes', []);
            $domain = Str::before($entity, '.');
            $capabilities = $this->resolveCapabilities($domain, $attributes);

            return response()->json([
                'status' => 'ok',
                'value' => [
                    'entity_id' => $entity,
                    'domain' => $domain,
                    'state' => $payload['state'] ?? 'unknown',
                    'friendly_name' => data_get($attributes, 'friendly_name', $entityId),
                    'unit_of_measurement' => data_get($attributes, 'unit_of_measurement'),
                    'capabilities' => $capabilities,
                    'attributes' => [
                        'brightness' => data_get($attributes, 'brightness'),
                        'current_temperature' => data_get($attributes, 'current_temperature'),
                        'temperature' => data_get($attributes, 'temperature'),
                        'current_humidity' => data_get($attributes, 'current_humidity'),
                        'humidity' => data_get($attributes, 'humidity'),
                        'hvac_action' => data_get($attributes, 'hvac_action'),
                        'battery_level' => data_get($attributes, 'battery_level'),
                        'device_class' => data_get($attributes, 'device_class'),
                        'rgb_color' => data_get($attributes, 'rgb_color'),
                        'supported_color_modes' => data_get($attributes, 'supported_color_modes'),
                        'color_mode' => data_get($attributes, 'color_mode'),
                    ],
                ],
                'checked_at' => now()->toIso8601String(),
            ]);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'offline',
                'message' => 'Errore connessione Home Assistant.',
                'entity_id' => $entityId,
                'error' => $exception->getMessage(),
            ], 503);
        }
    }

    private function fromHomeAssistantEnvCombo(Widget $widget): JsonResponse
    {
        $endpoint = trim((string) $widget->endpoint_url);
        if (! str_contains($endpoint, '|')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Configurazione widget combinato non valida.',
            ], 422);
        }

        [$temperatureEntityId, $humidityEntityId] = array_map('trim', explode('|', $endpoint, 2));
        if ($temperatureEntityId === '' || $humidityEntityId === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Configurazione widget combinato incompleta.',
            ], 422);
        }

        $config = HomeAssistantConfig::current();
        if (! $config || ! $config->enabled) {
            return response()->json([
                'status' => 'pending',
                'message' => 'Home Assistant non configurato.',
            ], 422);
        }

        try {
            $temperature = $this->fetchHomeAssistantState($config, $temperatureEntityId);
            $humidity = $this->fetchHomeAssistantState($config, $humidityEntityId);

            if (! $temperature || ! $humidity) {
                return response()->json([
                    'status' => 'offline',
                    'message' => 'Entita clima non raggiungibili.',
                    'entities' => [$temperatureEntityId, $humidityEntityId],
                ], 503);
            }

            $tempAttributes = (array) data_get($temperature, 'attributes', []);
            $humAttributes = (array) data_get($humidity, 'attributes', []);

            return response()->json([
                'status' => 'ok',
                'value' => [
                    'domain' => 'env_combo',
                    'temperature' => [
                        'entity_id' => (string) data_get($temperature, 'entity_id', $temperatureEntityId),
                        'friendly_name' => (string) data_get($tempAttributes, 'friendly_name', $temperatureEntityId),
                        'state' => (string) data_get($temperature, 'state', 'unknown'),
                        'unit_of_measurement' => (string) data_get($tempAttributes, 'unit_of_measurement', '°C'),
                    ],
                    'humidity' => [
                        'entity_id' => (string) data_get($humidity, 'entity_id', $humidityEntityId),
                        'friendly_name' => (string) data_get($humAttributes, 'friendly_name', $humidityEntityId),
                        'state' => (string) data_get($humidity, 'state', 'unknown'),
                        'unit_of_measurement' => (string) data_get($humAttributes, 'unit_of_measurement', '%'),
                    ],
                ],
                'checked_at' => now()->toIso8601String(),
            ]);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'offline',
                'message' => 'Errore connessione Home Assistant.',
                'error' => $exception->getMessage(),
            ], 503);
        }
    }

    private function fromHomeAssistantPiHoleCombo(Widget $widget): JsonResponse
    {
        $endpoint = trim((string) $widget->endpoint_url);
        $parts = array_map('trim', explode('|', $endpoint));
        if (count($parts) !== 5 || collect($parts)->contains(fn ($item) => $item === '')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Configurazione widget Pi-hole non valida.',
            ], 422);
        }

        [$adsBlockedTodayEntityId, $adsPercentTodayEntityId, $queriesTodayEntityId, $queriesCachedEntityId, $domainsBlockedEntityId] = $parts;

        $config = HomeAssistantConfig::current();
        if (! $config || ! $config->enabled) {
            return response()->json([
                'status' => 'pending',
                'message' => 'Home Assistant non configurato.',
            ], 422);
        }

        try {
            $states = [
                'ads_blocked_today' => $this->fetchHomeAssistantState($config, $adsBlockedTodayEntityId),
                'ads_percent_today' => $this->fetchHomeAssistantState($config, $adsPercentTodayEntityId),
                'queries_today' => $this->fetchHomeAssistantState($config, $queriesTodayEntityId),
                'queries_cached' => $this->fetchHomeAssistantState($config, $queriesCachedEntityId),
                'domains_blocked' => $this->fetchHomeAssistantState($config, $domainsBlockedEntityId),
            ];

            if (collect($states)->contains(fn ($item) => ! is_array($item))) {
                return response()->json([
                    'status' => 'offline',
                    'message' => 'Entita Pi-hole non raggiungibili.',
                    'entities' => $parts,
                ], 503);
            }

            $normalize = function (array $payload, string $fallbackEntityId): array {
                $attributes = (array) data_get($payload, 'attributes', []);
                return [
                    'entity_id' => (string) data_get($payload, 'entity_id', $fallbackEntityId),
                    'friendly_name' => (string) data_get($attributes, 'friendly_name', $fallbackEntityId),
                    'state' => (string) data_get($payload, 'state', 'unknown'),
                    'unit_of_measurement' => (string) data_get($attributes, 'unit_of_measurement', ''),
                ];
            };

            return response()->json([
                'status' => 'ok',
                'value' => [
                    'domain' => 'pihole_combo',
                    'metrics' => [
                        'ads_blocked_today' => $normalize($states['ads_blocked_today'], $adsBlockedTodayEntityId),
                        'ads_percent_today' => $normalize($states['ads_percent_today'], $adsPercentTodayEntityId),
                        'queries_today' => $normalize($states['queries_today'], $queriesTodayEntityId),
                        'queries_cached' => $normalize($states['queries_cached'], $queriesCachedEntityId),
                        'domains_blocked' => $normalize($states['domains_blocked'], $domainsBlockedEntityId),
                    ],
                ],
                'checked_at' => now()->toIso8601String(),
            ]);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'offline',
                'message' => 'Errore connessione Home Assistant.',
                'error' => $exception->getMessage(),
            ], 503);
        }
    }

    private function fromHomeAssistantSpeedtestCombo(Widget $widget): JsonResponse
    {
        $endpoint = trim((string) $widget->endpoint_url);
        $parts = array_map('trim', explode('|', $endpoint));
        if (count($parts) !== 3 || collect($parts)->contains(fn ($item) => $item === '')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Configurazione widget Speedtest non valida.',
            ], 422);
        }

        [$downloadEntityId, $uploadEntityId, $pingEntityId] = $parts;

        $config = HomeAssistantConfig::current();
        if (! $config || ! $config->enabled) {
            return response()->json([
                'status' => 'pending',
                'message' => 'Home Assistant non configurato.',
            ], 422);
        }

        try {
            $states = [
                'download' => $this->fetchHomeAssistantState($config, $downloadEntityId),
                'upload' => $this->fetchHomeAssistantState($config, $uploadEntityId),
                'ping' => $this->fetchHomeAssistantState($config, $pingEntityId),
            ];

            if (collect($states)->contains(fn ($item) => ! is_array($item))) {
                return response()->json([
                    'status' => 'offline',
                    'message' => 'Entita Speedtest non raggiungibili.',
                    'entities' => $parts,
                ], 503);
            }

            $normalize = function (array $payload, string $fallbackEntityId): array {
                $attributes = (array) data_get($payload, 'attributes', []);
                return [
                    'entity_id' => (string) data_get($payload, 'entity_id', $fallbackEntityId),
                    'friendly_name' => (string) data_get($attributes, 'friendly_name', $fallbackEntityId),
                    'state' => (string) data_get($payload, 'state', 'unknown'),
                    'unit_of_measurement' => (string) data_get($attributes, 'unit_of_measurement', ''),
                ];
            };

            return response()->json([
                'status' => 'ok',
                'value' => [
                    'domain' => 'speedtest_combo',
                    'metrics' => [
                        'download' => $normalize($states['download'], $downloadEntityId),
                        'upload' => $normalize($states['upload'], $uploadEntityId),
                        'ping' => $normalize($states['ping'], $pingEntityId),
                    ],
                ],
                'checked_at' => now()->toIso8601String(),
            ]);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'offline',
                'message' => 'Errore connessione Home Assistant.',
                'error' => $exception->getMessage(),
            ], 503);
        }
    }

    private function fetchHomeAssistantState(HomeAssistantConfig $config, string $entityId): ?array
    {
        $response = Http::timeout(8)
            ->acceptJson()
            ->withToken($config->access_token)
            ->baseUrl($config->base_url)
            ->get('/api/states/'.$entityId);

        if (! $response->successful()) {
            return null;
        }

        $payload = $response->json();

        return is_array($payload) ? $payload : null;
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
                'supported_color_modes' => $supportedModes,
            ];
        }

        if ($domain === 'switch') {
            return [
                'controllable' => true,
                'supports_dimmer' => false,
                'supports_color' => false,
                'supported_color_modes' => [],
            ];
        }

        if ($domain === 'scene') {
            return [
                'controllable' => true,
                'supports_dimmer' => false,
                'supports_color' => false,
                'supported_color_modes' => [],
            ];
        }

        return [
            'controllable' => false,
            'supports_dimmer' => false,
            'supports_color' => false,
            'supported_color_modes' => $supportedModes,
        ];
    }

    private function performSwitchAction(string $entityId, string $action): JsonResponse
    {
        $service = match ($action) {
            'turn_on' => 'turn_on',
            'turn_off' => 'turn_off',
            'toggle' => 'toggle',
            default => null,
        };

        if (! $service) {
            return response()->json(['status' => 'error', 'message' => 'Azione switch non valida.'], 422);
        }

        return $this->callHomeAssistantService('switch', $service, ['entity_id' => $entityId]);
    }

    private function performLightAction(string $entityId, string $action, mixed $value): JsonResponse
    {
        $service = 'turn_on';
        $data = ['entity_id' => $entityId];

        if ($action === 'turn_on') {
            $service = 'turn_on';
        } elseif ($action === 'turn_off') {
            $service = 'turn_off';
        } elseif ($action === 'toggle') {
            $service = 'toggle';
        } elseif ($action === 'set_brightness') {
            $brightness = max(0, min(100, (int) $value));
            $data['brightness_pct'] = $brightness;
        } elseif ($action === 'set_color') {
            if (! is_array($value) || count($value) !== 3) {
                return response()->json(['status' => 'error', 'message' => 'Colore non valido.'], 422);
            }
            $data['rgb_color'] = [
                max(0, min(255, (int) $value[0])),
                max(0, min(255, (int) $value[1])),
                max(0, min(255, (int) $value[2])),
            ];
        } else {
            return response()->json(['status' => 'error', 'message' => 'Azione luce non valida.'], 422);
        }

        return $this->callHomeAssistantService('light', $service, $data);
    }

    private function performSceneAction(string $entityId, string $action): JsonResponse
    {
        $service = match ($action) {
            'turn_on', 'activate' => 'turn_on',
            default => null,
        };

        if (! $service) {
            return response()->json(['status' => 'error', 'message' => 'Azione scena non valida.'], 422);
        }

        return $this->callHomeAssistantService('scene', $service, ['entity_id' => $entityId]);
    }

    private function callHomeAssistantService(string $domain, string $service, array $data): JsonResponse
    {
        $config = HomeAssistantConfig::current();

        if (! $config || ! $config->enabled) {
            return response()->json(['status' => 'error', 'message' => 'Home Assistant non configurato.'], 422);
        }

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->withToken($config->access_token)
                ->baseUrl($config->base_url)
                ->post("/api/services/{$domain}/{$service}", $data);

            if (! $response->successful()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Comando Home Assistant fallito.',
                    'http_status' => $response->status(),
                ], 503);
            }

            return response()->json([
                'status' => 'ok',
                'message' => 'Comando inviato.',
            ]);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'error',
                'message' => 'Errore connessione Home Assistant.',
                'error' => $exception->getMessage(),
            ], 503);
        }
    }
}
