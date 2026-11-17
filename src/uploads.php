<?php

require __DIR__ . '/db.php';

$routed = $_GET['__route'] ?? '';
$path = is_string($routed) && $routed !== ''
    ? rawurldecode($routed)
    : (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

if (!preg_match('#^/uploads/[A-Za-z0-9]+\.(png|jpe?g|webp)$#', $path)) {
    http_response_code(404);
    exit;
}

$stmt = $pdo->prepare("SELECT mime, encode(bytes, 'base64') AS data FROM event_images WHERE path = :path");
$stmt->execute(['path' => $path]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if ($row && is_string($row['data']) && $row['data'] !== '') {
    $binary = base64_decode($row['data'], true);
    if ($binary === false) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $row['mime']);
    header('Cache-Control: public, max-age=86400');
    echo $binary;
    exit;
}

$file = __DIR__ . $path;
if (is_file($file)) {
    header('Content-Type: ' . (mime_content_type($file) ?: 'application/octet-stream'));
    readfile($file);
    exit;
}

http_response_code(404);
