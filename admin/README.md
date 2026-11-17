# Админ-панель «Святцы»

SPA на Vue 3 (Vite + Vue Router + Pinia + Axios) для управления календарём святцев. Работает через REST API (`/api`) с JWT.

## Запуск

Публичная часть и API (Docker):

```bash
docker compose up -d
```

Если контейнер БД уже существовал до ЛР8, примените миграцию пользователей:

```bash
Get-Content db/migrate_users.sql | docker compose exec -T db psql -U admin -d svyatcy_db
```

Админ-панель:

```bash
cd admin
npm install
npm run dev
```

Откройте http://localhost:5173 — без токена будет редирект на `/login`.  
Учётная запись: `admin` / `admin12345`.

## API (кратко)

| Метод | URL | Auth |
|-------|-----|------|
| POST | `/api/auth/login` | нет |
| GET/POST | `/api/events` | JWT admin |
| GET/PUT/DELETE | `/api/events/{id}` | JWT admin |
| GET | `/api/categories` | JWT admin |

## Документация

Техническое задание: [docs/tz-admin.md](../docs/tz-admin.md)
