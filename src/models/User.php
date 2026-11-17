<?php

class User
{
    public const ROLES = ['admin', 'editor', 'user'];

    public static function findByLogin(PDO $pdo, string $login): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE login = :login LIMIT 1');
        $stmt->execute(['login' => $login]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function find(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function all(PDO $pdo): array
    {
        $stmt = $pdo->query(
            'SELECT id, login, name, role, is_active FROM users ORDER BY id ASC'
        );
        return array_map([self::class, 'publicProfile'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public static function create(PDO $pdo, array $data): array
    {
        $stmt = $pdo->prepare(
            'INSERT INTO users (login, pass_hash, name, role, is_active)
             VALUES (:login, :pass_hash, :name, :role, TRUE)
             RETURNING id, login, name, role, is_active'
        );
        $stmt->execute([
            'login' => $data['login'],
            'pass_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
            'name' => $data['name'],
            'role' => $data['role'],
        ]);
        return self::publicProfile($stmt->fetch(PDO::FETCH_ASSOC));
    }

    public static function setRole(PDO $pdo, int $id, string $role): ?array
    {
        $stmt = $pdo->prepare(
            'UPDATE users SET role = :role WHERE id = :id
             RETURNING id, login, name, role, is_active'
        );
        $stmt->execute(['id' => $id, 'role' => $role]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? self::publicProfile($row) : null;
    }

    public static function setActive(PDO $pdo, int $id, bool $active): ?array
    {
        $flag = $active ? 'TRUE' : 'FALSE';
        $stmt = $pdo->prepare(
            "UPDATE users SET is_active = {$flag} WHERE id = :id
             RETURNING id, login, name, role, is_active"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? self::publicProfile($row) : null;
    }

    public static function delete(PDO $pdo, int $id): bool
    {
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public static function publicProfile(array $user): array
    {
        return [
            'id' => (int) $user['id'],
            'login' => $user['login'],
            'name' => $user['name'] ?? '',
            'role' => $user['role'] ?? '',
            'is_active' => in_array($user['is_active'] ?? true, [true, 1, '1', 't', 'true'], true),
        ];
    }
}
