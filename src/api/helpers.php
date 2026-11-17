<?php

const API_ALLOWED_ORIGIN = 'http://localhost:5173';

function apply_cors_headers(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $allowed = in_array($origin, [API_ALLOWED_ORIGIN, 'http://127.0.0.1:5173'], true);
    if (!$allowed && $origin !== '' && $host !== '') {
        $allowed = $origin === 'https://' . $host || $origin === 'http://' . $host;
    }
    if ($allowed) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
        header('Access-Control-Allow-Credentials: true');
    }
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    header('Access-Control-Max-Age: 86400');
}

function send_json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function get_json_payload(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        send_json_response(['error' => 'Некорректный JSON в теле запроса'], 400);
    }

    return $data;
}

function require_staff(): array
{
    $user = authenticate_jwt();
    if (!in_array($user['role'] ?? '', ['admin', 'editor'], true)) {
        send_json_response(['error' => 'Недостаточно прав для выполнения операции'], 403);
    }
    return $user;
}

function require_admin(): array
{
    $user = authenticate_jwt();
    if (($user['role'] ?? '') !== 'admin') {
        send_json_response(['error' => 'Недостаточно прав для выполнения операции'], 403);
    }
    return $user;
}

function store_uploaded_image(string $dataUrl): string
{
    if (!preg_match('#^data:image/(png|jpeg|webp);base64,([A-Za-z0-9+/=\r\n]+)$#', $dataUrl, $matches)) {
        send_json_response(['error' => 'Изображение должно быть в формате PNG, JPEG или WebP'], 400);
    }

    $binary = base64_decode($matches[2], true);
    if ($binary === false || strlen($binary) > 1500000) {
        send_json_response(['error' => 'Изображение слишком большое: не более 1,5 МБ'], 400);
    }

    $ext = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
    $mime = $matches[1] === 'jpeg' ? 'image/jpeg' : 'image/' . $matches[1];
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    $path = '/uploads/' . $name;
    $dir = dirname(__DIR__) . '/uploads';
    if ((is_dir($dir) || @mkdir($dir, 0775, true)) && is_writable($dir)) {
        file_put_contents($dir . '/' . $name, $binary);
    }
    if (!isset($GLOBALS['pdo']) || !$GLOBALS['pdo'] instanceof PDO) {
        send_json_response(['error' => 'Не удалось сохранить изображение'], 500);
    }
    $stmt = $GLOBALS['pdo']->prepare(
        'INSERT INTO event_images (path, mime, bytes) VALUES (:path, :mime, decode(:bytes, \'hex\'))'
    );
    $stmt->execute([
        'path' => $path,
        'mime' => $mime,
        'bytes' => bin2hex($binary),
    ]);
    return $path;
}

function delete_upload(?string $path): void
{
    if (!$path || !str_starts_with($path, '/uploads/')) {
        return;
    }
    $full = dirname(__DIR__) . $path;
    if (is_file($full)) {
        unlink($full);
    }
    if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
        $stmt = $GLOBALS['pdo']->prepare('DELETE FROM event_images WHERE path = :path');
        $stmt->execute(['path' => $path]);
    }
}

function apply_image_field(array $payload, array $data, ?string $previousPath = null): array
{
    if (!empty($payload['remove_image'])) {
        delete_upload($previousPath);
        $data['image_path'] = null;
        return $data;
    }
    if (!empty($payload['image']) && is_string($payload['image'])) {
        $stored = store_uploaded_image($payload['image']);
        delete_upload($previousPath);
        $data['image_path'] = $stored;
    }
    return $data;
}

function parse_api_path(): string
{
    $routed = $_GET['__route'] ?? '';
    $uri = is_string($routed) && $routed !== ''
        ? $routed
        : (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $uri = rawurldecode($uri);

    if (str_starts_with($uri, '/api')) {
        $uri = substr($uri, 4);
    }

    $uri = '/' . ltrim($uri, '/');
    if ($uri !== '/') {
        $uri = rtrim($uri, '/');
    }

    return $uri === '' ? '/' : $uri;
}
