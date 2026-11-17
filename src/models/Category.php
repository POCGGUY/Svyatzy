<?php

class Category
{
    public const OPTIONS = [
        'apostles' => 'Апостолы',
        'martyrs' => 'Мученики',
        'prophets' => 'Пророки',
        'saints' => 'Святители',
        'reverend' => 'Преподобные',
        'holidays' => 'Праздники',
    ];

    public static function map(PDO $pdo): array
    {
        $stmt = $pdo->query('SELECT code, title FROM categories ORDER BY title');
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $map[$row['code']] = $row['title'];
        }
        return $map ?: self::OPTIONS;
    }

    public static function all(PDO $pdo): array
    {
        $list = [];
        foreach (self::map($pdo) as $code => $title) {
            $list[] = ['code' => $code, 'title' => $title];
        }
        return $list;
    }

    public static function exists(PDO $pdo, string $code): bool
    {
        $stmt = $pdo->prepare('SELECT 1 FROM categories WHERE code = :code');
        $stmt->execute(['code' => $code]);
        return (bool) $stmt->fetchColumn();
    }

    public static function create(PDO $pdo, string $code, string $title): array
    {
        $stmt = $pdo->prepare(
            'INSERT INTO categories (code, title) VALUES (:code, :title) RETURNING code, title'
        );
        $stmt->execute(['code' => $code, 'title' => $title]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function update(PDO $pdo, string $code, string $title): ?array
    {
        $stmt = $pdo->prepare(
            'UPDATE categories SET title = :title WHERE code = :code RETURNING code, title'
        );
        $stmt->execute(['code' => $code, 'title' => $title]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function delete(PDO $pdo, string $code): bool
    {
        $used = $pdo->prepare('SELECT COUNT(*) FROM events WHERE category = :code');
        $used->execute(['code' => $code]);
        if ((int) $used->fetchColumn() > 0) {
            return false;
        }
        $stmt = $pdo->prepare('DELETE FROM categories WHERE code = :code');
        $stmt->execute(['code' => $code]);
        return $stmt->rowCount() > 0;
    }

    public static function label(PDO $pdo, ?string $code): string
    {
        if ($code === null || $code === '') {
            return '';
        }
        $map = self::map($pdo);
        return $map[$code] ?? $code;
    }
}
