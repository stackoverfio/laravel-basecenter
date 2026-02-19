# Base Center

Base Center e' una dashboard personale self-hosted sviluppata in Laravel.

Obiettivo: avere un pannello unico per shortcut e widget di stato (JSON e Home Assistant), ottimizzato mobile-first ma usabile anche desktop.

## Stack

- Laravel 12
- Blade
- Tailwind CSS
- Alpine.js
- SQLite

## Funzionalita principali

- Dashboard con:
  - `Shortcuts` (card link personalizzabili)
  - `Status Widgets` (polling automatico)
- Editor con CRUD completo per:
  - Shortcuts
  - Widgets
- Integrazione Home Assistant:
  - connessione via API + WebSocket registry
  - rilevazione entita
  - aggiunta/rimozione rapida widget da entita
- Tema `Dark/Light` con switch nel menu
- Middleware `internal-only` (stub V1 per restrizioni future)

## Requisiti

- PHP >= 8.2
- Composer
- Node.js + npm

## Installazione

1. Clona il repository
2. Installa dipendenze backend

```bash
composer install
```

3. Crea il file env

```bash
cp .env.example .env
php artisan key:generate
```

4. Prepara SQLite

```bash
touch database/database.sqlite
```

5. Migra e seeda

```bash
php artisan migrate --seed
```

6. Installa dipendenze frontend e build

```bash
npm install
npm run build
```

7. Avvia in locale

```bash
php artisan serve
```

## Sviluppo

Per sviluppo frontend live:

```bash
npm run dev
```

In parallelo:

```bash
php artisan serve
```

## Rotte principali

- `GET /` Dashboard
- `GET /editor` Editor/Config
- `GET /integrations/home-assistant` Integrazione Home Assistant

API:

- `GET /api/widgets`
- `GET /api/widgets/{widget}/data`
- `POST /api/widgets/{widget}/action`

## Configurazione Home Assistant

Nella pagina `Home Assistant` inserisci:

- Base URL (es. `https://homeassistant.local:8123`)
- Long-Lived Access Token

La discovery usa:

- `GET /api/states`
- WebSocket `/api/websocket` per `device_registry` + `entity_registry`

## Note sicurezza

- V1 non include autenticazione applicativa
- Accesso previsto dietro reverse proxy / rete interna
- Non committare mai `.env` o token

## Test

```bash
php artisan test
```

## Build produzione

```bash
npm run build
php artisan optimize
```

## Licenza

Progetto basato su Laravel (MIT).
