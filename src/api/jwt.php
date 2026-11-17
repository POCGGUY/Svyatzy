<?php

function jwt_secret(): string
{
    $fromEnv = getenv('JWT_SECRET');
    if (is_string($fromEnv) && $fromEnv !== '') {
        return $fromEnv;
    }
    return 'SvyatzyAdmin_v1_MegaSuperSecretKey';
}

function base64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode(string $data): string
{
    $remainder = strlen($data) % 4;
    if ($remainder) {
        $data .= str_repeat('=', 4 - $remainder);
    }
    return base64_decode(strtr($data, '-_', '+/')) ?: '';
}

function generate_jwt(array $payload): string
{
    $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256'], JSON_UNESCAPED_UNICODE);

    $payload['iat'] = time();
    $payload['exp'] = time() + (2 * 60 * 60);

    $base64UrlHeader = base64url_encode($header);
    $base64UrlPayload = base64url_encode(json_encode($payload, JSON_UNESCAPED_UNICODE));

    $signature = hash_hmac('sha256', $base64UrlHeader . '.' . $base64UrlPayload, jwt_secret(), true);
    $base64UrlSignature = base64url_encode($signature);

    return $base64UrlHeader . '.' . $base64UrlPayload . '.' . $base64UrlSignature;
}

function authenticate_jwt(): array
{
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    if (!$headers) {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
                $headers[$name] = $value;
            }
        }
    }

    $authHeader = '';
    foreach ($headers as $name => $value) {
        if (strcasecmp($name, 'Authorization') === 0) {
            $authHeader = $value;
            break;
        }
    }

    if ($authHeader === '') {
        send_json_response(['error' => 'Токен авторизации отсутствует'], 401);
    }

    if (!preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
        send_json_response(['error' => 'Неверный формат заголовка Authorization'], 400);
    }

    $jwt = $matches[1];
    $tokenParts = explode('.', $jwt);
    if (count($tokenParts) !== 3) {
        send_json_response(['error' => 'Некорректная структура токена'], 401);
    }

    [$headerPart, $payloadPart, $signaturePart] = $tokenParts;

    $validSignature = hash_hmac('sha256', $headerPart . '.' . $payloadPart, jwt_secret(), true);
    if (!hash_equals(base64url_encode($validSignature), $signaturePart)) {
        send_json_response(['error' => 'Подпись токена не верна (токен подделан)'], 401);
    }

    $payload = json_decode(base64url_decode($payloadPart), true);
    if (!is_array($payload)) {
        send_json_response(['error' => 'Некорректная полезная нагрузка токена'], 401);
    }

    if (isset($payload['exp']) && (int) $payload['exp'] < time()) {
        send_json_response(['error' => 'Срок действия токена истек, авторизуйтесь снова'], 401);
    }

    return $payload;
}
