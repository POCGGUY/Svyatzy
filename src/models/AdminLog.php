<?php

class AdminLog
{
    public static function write(PDO $pdo, array $user, string $action, string $detail = ''): void
    {
        $stmt = $pdo->prepare(
            'INSERT INTO admin_logs (user_id, user_login, action, detail)
             VALUES (:user_id, :user_login, :action, :detail)'
        );
        $stmt->execute([
            'user_id' => isset($user['id']) ? (int) $user['id'] : null,
            'user_login' => (string) ($user['login'] ?? ''),
            'action' => $action,
            'detail' => $detail,
        ]);
    }

    public static function latest(PDO $pdo, int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));
        $stmt = $pdo->query(
            "SELECT id, user_id, user_login, action, detail, created_at
             FROM admin_logs
             ORDER BY id DESC
             LIMIT {$limit}"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
