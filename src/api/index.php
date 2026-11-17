<?php

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/jwt.php';
require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../models/AdminLog.php';
require_once __DIR__ . '/../models/Stats.php';

apply_cors_headers();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_api_path();

try {
    if ($method === 'POST' && $path === '/auth/login') {
        $payload = get_json_payload();
        $login = isset($payload['login']) ? trim((string) $payload['login']) : '';
        $password = isset($payload['password']) ? (string) $payload['password'] : '';

        if ($login === '' || $password === '') {
            send_json_response(['error' => 'Логин и пароль обязательны'], 400);
        }

        $user = User::findByLogin($pdo, $login);
        if (!$user || !password_verify($password, $user['pass_hash'])) {
            send_json_response(['error' => 'Неверный логин или пароль'], 401);
        }

        if (!in_array($user['is_active'] ?? true, [true, 1, '1', 't', 'true'], true)) {
            send_json_response(['error' => 'Учётная запись отключена'], 403);
        }

        if (!in_array($user['role'] ?? '', ['admin', 'editor'], true)) {
            send_json_response(['error' => 'Вход в панель доступен администратору и редактору'], 403);
        }

        $profile = User::publicProfile($user);
        AdminLog::write($pdo, $profile, 'login', 'Вход в панель');
        send_json_response([
            'token' => generate_jwt($profile),
            'user' => $profile,
        ]);
    }

    if ($method === 'POST' && $path === '/auth/logout') {
        $user = require_staff();
        AdminLog::write($pdo, $user, 'logout', 'Выход из панели');
        send_json_response(['ok' => true]);
    }

    if ($method === 'GET' && $path === '/stats') {
        require_staff();
        send_json_response(Stats::summary($pdo));
    }

    if ($method === 'GET' && $path === '/logs') {
        require_admin();
        send_json_response(AdminLog::latest($pdo));
    }

    if (preg_match('#^/categories/([a-z][a-z0-9_]{1,31})$#', $path, $categoryMatch)) {
        $code = $categoryMatch[1];
    } else {
        $code = null;
    }
    if ($path === '/categories' || $code !== null) {
        if ($method === 'GET' && $code === null) {
            require_staff();
            send_json_response(Category::all($pdo));
        }
        if ($method === 'POST' && $code === null) {
            $actor = require_staff();
            $payload = get_json_payload();
            $newCode = isset($payload['code']) ? trim((string) $payload['code']) : '';
            $title = isset($payload['title']) ? trim((string) $payload['title']) : '';
            if (!preg_match('/^[a-z][a-z0-9_]{1,31}$/', $newCode)) {
                send_json_response(['error' => 'Код лика: латиница, от 2 до 32 символов'], 400);
            }
            if ($title === '') {
                send_json_response(['error' => 'Название лика обязательно'], 400);
            }
            if (Category::exists($pdo, $newCode)) {
                send_json_response(['error' => 'Такой код уже есть'], 409);
            }
            $created = Category::create($pdo, $newCode, $title);
            AdminLog::write($pdo, $actor, 'category.create', $newCode);
            send_json_response($created, 201);
        }
        if ($method === 'PUT' && $code !== null) {
            $actor = require_staff();
            $payload = get_json_payload();
            $title = isset($payload['title']) ? trim((string) $payload['title']) : '';
            if ($title === '') {
                send_json_response(['error' => 'Название лика обязательно'], 400);
            }
            $updated = Category::update($pdo, $code, $title);
            if (!$updated) {
                send_json_response(['error' => 'Лик не найден'], 404);
            }
            AdminLog::write($pdo, $actor, 'category.update', $code);
            send_json_response($updated);
        }
        if ($method === 'DELETE' && $code !== null) {
            $actor = require_staff();
            if (!Category::exists($pdo, $code)) {
                send_json_response(['error' => 'Лик не найден'], 404);
            }
            if (!Category::delete($pdo, $code)) {
                send_json_response(['error' => 'Нельзя удалить лик, пока к нему привязаны события'], 409);
            }
            AdminLog::write($pdo, $actor, 'category.delete', $code);
            send_json_response(['ok' => true]);
        }
        send_json_response(['error' => 'Метод не поддерживается для /categories'], 405);
    }

    if (preg_match('#^/users(?:/(\d+)(?:/(role|active))?)?$#', $path, $userMatch)) {
        $actor = require_admin();
        $userId = isset($userMatch[1]) ? (int) $userMatch[1] : null;
        $action = $userMatch[2] ?? null;

        if ($method === 'GET' && $userId === null) {
            send_json_response(User::all($pdo));
        }

        if ($method === 'POST' && $userId === null) {
            $payload = get_json_payload();
            $login = isset($payload['login']) ? trim((string) $payload['login']) : '';
            $password = isset($payload['password']) ? (string) $payload['password'] : '';
            $name = isset($payload['name']) ? trim((string) $payload['name']) : '';
            $role = isset($payload['role']) ? trim((string) $payload['role']) : 'user';
            if (!preg_match('/^[a-zA-Z0-9._-]{3,64}$/', $login)) {
                send_json_response(['error' => 'Логин: латиница и цифры, от 3 символов'], 400);
            }
            if (strlen($password) < 6) {
                send_json_response(['error' => 'Пароль не короче 6 символов'], 400);
            }
            if (!in_array($role, User::ROLES, true)) {
                send_json_response(['error' => 'Неизвестная роль'], 400);
            }
            if (User::findByLogin($pdo, $login)) {
                send_json_response(['error' => 'Такой логин уже занят'], 409);
            }
            $created = User::create($pdo, [
                'login' => $login,
                'password' => $password,
                'name' => $name !== '' ? $name : $login,
                'role' => $role,
            ]);
            AdminLog::write($pdo, $actor, 'user.create', $login . ' / ' . $role);
            send_json_response($created, 201);
        }

        if ($userId !== null && $method === 'PUT' && $action === 'role') {
            if ((int) ($actor['id'] ?? 0) === $userId) {
                send_json_response(['error' => 'Нельзя сменить собственную роль'], 400);
            }
            $payload = get_json_payload();
            $role = isset($payload['role']) ? trim((string) $payload['role']) : '';
            if (!in_array($role, User::ROLES, true)) {
                send_json_response(['error' => 'Неизвестная роль'], 400);
            }
            $updated = User::setRole($pdo, $userId, $role);
            if (!$updated) {
                send_json_response(['error' => 'Пользователь не найден'], 404);
            }
            AdminLog::write($pdo, $actor, 'user.role', $updated['login'] . ' → ' . $role);
            send_json_response($updated);
        }

        if ($userId !== null && $method === 'PUT' && $action === 'active') {
            if ((int) ($actor['id'] ?? 0) === $userId) {
                send_json_response(['error' => 'Нельзя заблокировать собственную учётную запись'], 400);
            }
            $payload = get_json_payload();
            $active = filter_var($payload['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $updated = User::setActive($pdo, $userId, $active);
            if (!$updated) {
                send_json_response(['error' => 'Пользователь не найден'], 404);
            }
            AdminLog::write($pdo, $actor, $active ? 'user.unblock' : 'user.block', $updated['login']);
            send_json_response($updated);
        }

        if ($userId !== null && $method === 'DELETE' && $action === null) {
            if ((int) ($actor['id'] ?? 0) === $userId) {
                send_json_response(['error' => 'Нельзя удалить собственную учётную запись'], 400);
            }
            $existing = User::find($pdo, $userId);
            if (!$existing || !User::delete($pdo, $userId)) {
                send_json_response(['error' => 'Пользователь не найден'], 404);
            }
            AdminLog::write($pdo, $actor, 'user.delete', $existing['login']);
            send_json_response(['ok' => true]);
        }

        send_json_response(['error' => 'Метод не поддерживается для /users'], 405);
    }

    if (preg_match('#^/events(?:/(\d+))?$#', $path, $matches)) {
        $eventId = isset($matches[1]) ? (int) $matches[1] : null;

        if ($method === 'GET' && $eventId === null) {
            require_staff();
            send_json_response(Event::paginate($pdo, $_GET));
        }

        if ($method === 'GET' && $eventId !== null) {
            require_staff();
            $event = Event::find($pdo, $eventId);
            if (!$event) {
                send_json_response(['error' => 'Событие не найдено'], 404);
            }
            send_json_response($event);
        }

        if ($method === 'POST' && $eventId === null) {
            $actor = require_staff();
            $payload = get_json_payload();
            $data = apply_image_field($payload, Event::normalizePayload($payload));
            $error = Event::validate($pdo, $data);
            if ($error !== null) {
                send_json_response(['error' => $error], 400);
            }
            $created = Event::create($pdo, $data);
            AdminLog::write($pdo, $actor, 'event.create', (string) $created['title']);
            send_json_response($created, 201);
        }

        if ($method === 'PUT' && $eventId !== null) {
            $actor = require_staff();
            $current = Event::find($pdo, $eventId);
            if (!$current) {
                send_json_response(['error' => 'Событие не найдено'], 404);
            }
            $payload = get_json_payload();
            $data = apply_image_field($payload, Event::normalizePayload($payload), $current['image_path'] ?? null);
            $error = Event::validate($pdo, $data);
            if ($error !== null) {
                send_json_response(['error' => $error], 400);
            }
            $updated = Event::update($pdo, $eventId, $data);
            AdminLog::write($pdo, $actor, 'event.update', (string) ($updated['title'] ?? $eventId));
            send_json_response($updated);
        }

        if ($method === 'DELETE' && $eventId !== null) {
            $actor = require_staff();
            $current = Event::find($pdo, $eventId);
            if (!$current || !Event::delete($pdo, $eventId)) {
                send_json_response(['error' => 'Событие не найдено'], 404);
            }
            delete_upload($current['image_path'] ?? null);
            AdminLog::write($pdo, $actor, 'event.delete', (string) $current['title']);
            send_json_response(['ok' => true]);
        }

        send_json_response(['error' => 'Метод не поддерживается для /events'], 405);
    }

    send_json_response(['error' => 'Эндпоинт не найден'], 404);
} catch (Throwable $e) {
    error_log($e->getMessage());
    send_json_response(['error' => 'Внутренняя ошибка сервера'], 500);
}
