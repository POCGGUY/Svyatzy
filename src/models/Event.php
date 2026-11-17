<?php

require_once __DIR__ . '/Category.php';

class Event
{
    public static function upcoming(PDO $pdo, int $limit = 3): array
    {
        $limit = max(1, (int) $limit);
        $stmt = $pdo->query(
            "SELECT * FROM events WHERE event_date >= CURRENT_DATE ORDER BY event_date ASC LIMIT {$limit}"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function byMonth(PDO $pdo, string $ym): array
    {
        $stmt = $pdo->prepare(
            "SELECT * FROM events WHERE TO_CHAR(event_date, 'YYYY-MM') = :ym ORDER BY event_date ASC"
        );
        $stmt->execute(['ym' => $ym]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function search(PDO $pdo, string $query = '', string $category = ''): array
    {
        $sql = 'SELECT * FROM events WHERE 1=1';
        $params = [];

        if ($query !== '') {
            $sql .= ' AND (title ILIKE :q OR description ILIKE :q)';
            $params['q'] = '%' . $query . '%';
        }

        if ($category !== '') {
            $sql .= ' AND category = :category';
            $params['category'] = $category;
        }

        $sql .= ' ORDER BY event_date ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function all(PDO $pdo): array
    {
        $stmt = $pdo->query('SELECT * FROM events ORDER BY event_date ASC, id ASC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function paginate(PDO $pdo, array $query): array
    {
        $page = max(1, (int) ($query['page'] ?? 1));
        $perPage = min(50, max(1, (int) ($query['per_page'] ?? 10)));
        $search = trim((string) ($query['q'] ?? ''));
        $category = trim((string) ($query['category'] ?? ''));
        $sort = (string) ($query['sort'] ?? 'event_date');
        $direction = strtolower((string) ($query['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $allowedSort = ['event_date', 'title', 'id', 'views_count'];
        if (!in_array($sort, $allowedSort, true)) {
            $sort = 'event_date';
        }

        $where = 'WHERE 1=1';
        $params = [];
        if ($search !== '') {
            $where .= ' AND (title ILIKE :q OR description ILIKE :q)';
            $params['q'] = '%' . $search . '%';
        }
        if ($category !== '') {
            $where .= ' AND category = :category';
            $params['category'] = $category;
        }

        $count = $pdo->prepare("SELECT COUNT(*) FROM events {$where}");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $stmt = $pdo->prepare(
            "SELECT * FROM events {$where} ORDER BY {$sort} {$direction}, id ASC LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    public static function registerImpressions(PDO $pdo, array $ids): void
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("UPDATE events SET views_count = views_count + 1 WHERE id IN ({$placeholders})");
        $stmt->execute($ids);
    }

    public static function find(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM events WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function create(PDO $pdo, array $data): array
    {
        $stmt = $pdo->prepare(
            'INSERT INTO events (title, description, event_date, category, image_path)
             VALUES (:title, :description, :event_date, :category, :image_path)
             RETURNING *'
        );
        $stmt->execute([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'event_date' => $data['event_date'],
            'category' => $data['category'] ?? null,
            'image_path' => $data['image_path'] ?? null,
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function update(PDO $pdo, int $id, array $data): ?array
    {
        $sql = 'UPDATE events
             SET title = :title,
                 description = :description,
                 event_date = :event_date,
                 category = :category';
        $params = [
            'id' => $id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'event_date' => $data['event_date'],
            'category' => $data['category'] ?? null,
        ];
        if (array_key_exists('image_path', $data)) {
            $sql .= ', image_path = :image_path';
            $params['image_path'] = $data['image_path'];
        }
        $sql .= ' WHERE id = :id RETURNING *';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function delete(PDO $pdo, int $id): bool
    {
        $stmt = $pdo->prepare('DELETE FROM events WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public static function normalizePayload(array $payload): array
    {
        return [
            'title' => isset($payload['title']) ? trim((string) $payload['title']) : '',
            'description' => isset($payload['description']) ? trim((string) $payload['description']) : '',
            'event_date' => isset($payload['event_date']) ? trim((string) $payload['event_date']) : '',
            'category' => isset($payload['category']) ? trim((string) $payload['category']) : '',
        ];
    }

    public static function validate(PDO $pdo, array $data): ?string
    {
        if ($data['title'] === '') {
            return 'Название обязательно';
        }
        if (preg_match('/^.{0,2}$/us', $data['title'])) {
            return 'Название должно быть не короче 3 символов';
        }
        if ($data['event_date'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['event_date'])) {
            return 'Укажите корректную дату (YYYY-MM-DD)';
        }
        if ($data['category'] === '' || !Category::exists($pdo, $data['category'])) {
            return 'Укажите лик из справочника';
        }
        if (preg_match('/^.{2001,}$/us', $data['description'])) {
            return 'Описание не длиннее 2000 символов';
        }
        return null;
    }
}
