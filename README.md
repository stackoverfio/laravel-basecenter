# Base Center

Base Center e' una dashboard personale self-hosted sviluppata in Laravel.

Obiettivo: avere un pannello unico per shortcut e widget di stato (JSON e Home Assistant), ottimizzato mobile-first ma usabile anche desktop.

## Stack

- Laravel 12
- Blade + Livewire (v2)
- Tailwind CSS
- Alpine.js
- SQLite

## Funzionalita principali

- Dashboard one-page con:
  - `Shortcuts` (card link personalizzabili)
  - `Status Widgets` (polling automatico)
- Modalita `Editor` nella stessa pagina (`/?mode=editor`) con CRUD:
  - Shortcuts
  - Widgets
- Integrazione Home Assistant dentro l'Editor:
  - discovery entita da API + WebSocket registry
  - filtri per tipo/dispositivo
  - aggiunta/rimozione rapida widget da entita
- Pagina `Impostazioni` dedicata alla configurazione API Home Assistant
- Tema `Dark/Light` con switch nel menu
- Middleware `internal-only` (stub V1 per restrizioni future)

## Novita v2

- Migrazione UI principale a Livewire
- Architettura one-page app style (dashboard + editor)
- Menu top a icone (edit, settings, close, theme)
- Editor Home Assistant embedded nella modalita editor
- Configurazione API spostata in `Settings` dedicato
- Stabilizzazione integrazione Livewire lato frontend (bundle ESM)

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

- `GET /` Dashboard (con `?mode=editor` per modalita editor)
- `GET /editor` redirect compatibilita -> `/?mode=editor`
- `GET /integrations/home-assistant` Entita Home Assistant
- `GET /settings` Impostazioni API Home Assistant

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
