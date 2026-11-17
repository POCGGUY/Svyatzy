<?php

class Stats
{
    public static function summary(PDO $pdo): array
    {
        $events = (int) $pdo->query('SELECT COUNT(*) FROM events')->fetchColumn();
        $users = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $categories = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
        $views = (int) $pdo->query('SELECT COUNT(*) FROM page_views')->fetchColumn();
        $eventViews = (int) $pdo->query('SELECT COALESCE(SUM(views_count), 0) FROM events')->fetchColumn();

        $byCategory = $pdo->query(
            'SELECT c.code, c.title, COUNT(e.id) AS total
             FROM categories c
             LEFT JOIN events e ON e.category = c.code
             GROUP BY c.code, c.title
             ORDER BY total DESC, c.title'
        )->fetchAll(PDO::FETCH_ASSOC);

        $byDay = $pdo->query(
            "SELECT TO_CHAR(viewed_at, 'YYYY-MM-DD') AS day, COUNT(*) AS total
             FROM page_views
             WHERE viewed_at >= NOW() - INTERVAL '6 days'
             GROUP BY day
             ORDER BY day"
        )->fetchAll(PDO::FETCH_ASSOC);

        $upcoming = $pdo->query(
            "SELECT id, title, event_date, category
             FROM events
             WHERE event_date >= CURRENT_DATE
             ORDER BY event_date ASC, id ASC
             LIMIT 5"
        )->fetchAll(PDO::FETCH_ASSOC);

        return [
            'events' => $events,
            'users' => $users,
            'categories' => $categories,
            'views' => $views,
            'event_views' => $eventViews,
            'by_category' => array_map(static function (array $row): array {
                return [
                    'code' => $row['code'],
                    'title' => $row['title'],
                    'total' => (int) $row['total'],
                ];
            }, $byCategory),
            'by_day' => array_map(static function (array $row): array {
                return [
                    'day' => $row['day'],
                    'total' => (int) $row['total'],
                ];
            }, $byDay),
            'upcoming' => $upcoming,
        ];
    }
}
