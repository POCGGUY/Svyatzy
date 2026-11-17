# Святцы

Публичный календарь на PHP и PostgreSQL и административная панель на Vue.

## Запуск локально

Нужны Docker и Node.js 22.

```powershell
cd Svyatzy
docker compose up -d --build
cd admin
npm install
npm run dev
```

Публичная часть: http://127.0.0.1/

Панель: http://127.0.0.1:5173/

Администратор: `admin` / `admin12345`

Редактор: `editor` / `editor12345`

Читатель `student` / `student12345` в панель не входит.

Секрет подписи веб-токена берётся из переменной окружения `JWT_SECRET`. Пример есть в `.env.example`. Если переменная не задана, используется значение по умолчанию из `src/api/jwt.php`.

## База на Neon

Строки подключения проекта Neon лежат в `.env.local`. PHP берёт прямую строку `DATABASE_URL_UNPOOLED`. Контейнер читает этот файл сам.

В пустой базе Neon один раз выполни SQL из `db/init.sql`. В начале файла есть `DROP TABLE`: это нормально только для пустой базы, повторно его запускать не надо. Таблицы ликов, журнала и просмотров сайт создаст сам при первом открытии страницы.

Дальше пересоздай контейнер PHP, чтобы он увидел переменные:

```powershell
docker compose up -d --force-recreate php
```

Локальный контейнер `db` при этом можно не удалять. Сайт его больше не использует, пока задан `DATABASE_URL`.

## Публикация на Vercel

Сайт публикуется контейнером FrankenPHP. В репозитории для этого лежат `Dockerfile`, `Caddyfile` и `vercel.json`. Панель собирается в `/admin/`, API остаётся на `/api`. Строки подключения в git не попадают: на Vercel задаются `DATABASE_URL_UNPOOLED` и `JWT_SECRET`. Перед первым открытием сайта в пустой базе Neon один раз выполняется `db/init.sql`.

## Сборка панели

```powershell
cd admin
npm run build
```

Каталог `admin/dist` можно отдать тем же веб-сервером. Запросы `/api` проксируются на PHP. Для Apache в `src/.htaccess` запросы `/api` направляются в `src/api/index.php`. В Docker используется nginx, файл `nginx/default.conf`.

## Программный интерфейс

Базовый адрес: `http://127.0.0.1/api`

Вход: `POST /api/auth/login` с полями `login` и `password`. Ответ содержит веб-токен JSON (JWT – с англ. яз. JSON Web Token). Дальше заголовок `Authorization: Bearer <токен>`.

Выход: `POST /api/auth/logout`

События: `GET /api/events` (параметры `page`, `per_page`, `q`, `category`, `sort`, `dir`), `GET/PUT/DELETE /api/events/{id}`, `POST /api/events`. В теле можно передать изображение как data URL в поле `image`.

Лики: `GET/POST /api/categories`, `PUT/DELETE /api/categories/{code}`

Пользователи, только администратор: `GET/POST /api/users`, `PUT /api/users/{id}/role`, `PUT /api/users/{id}/active`, `DELETE /api/users/{id}`

Статистика: `GET /api/stats`

Журнал: `GET /api/logs`

Описание также открывается в Swagger UI: http://127.0.0.1/docs/
