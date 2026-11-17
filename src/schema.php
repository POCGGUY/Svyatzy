<?php

require_once __DIR__ . '/models/Category.php';

function ensure_lab_schema(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS categories (
            code VARCHAR(50) PRIMARY KEY,
            title VARCHAR(120) NOT NULL
        )'
    );

    $insertCategory = $pdo->prepare(
        'INSERT INTO categories (code, title) VALUES (:code, :title)
         ON CONFLICT (code) DO NOTHING'
    );
    foreach (Category::OPTIONS as $code => $title) {
        $insertCategory->execute(['code' => $code, 'title' => $title]);
    }

    $pdo->exec('ALTER TABLE events ADD COLUMN IF NOT EXISTS image_path VARCHAR(255)');
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS event_images (
            path VARCHAR(255) PRIMARY KEY,
            mime VARCHAR(32) NOT NULL,
            bytes BYTEA NOT NULL
        )'
    );
    $pdo->exec('ALTER TABLE events ADD COLUMN IF NOT EXISTS views_count INTEGER NOT NULL DEFAULT 0');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS admin_logs (
            id SERIAL PRIMARY KEY,
            user_id INTEGER,
            user_login VARCHAR(64) NOT NULL,
            action VARCHAR(64) NOT NULL,
            detail TEXT,
            created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS page_views (
            id SERIAL PRIMARY KEY,
            path VARCHAR(120) NOT NULL,
            viewed_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
        )'
    );

    $insertUser = $pdo->prepare(
        'INSERT INTO users (login, pass_hash, name, role, is_active)
         VALUES (:login, :pass_hash, :name, :role, TRUE)
         ON CONFLICT (login) DO NOTHING'
    );
    $insertUser->execute([
        'login' => 'editor',
        'pass_hash' => '$2y$12$gJWfqanQaNIURnYOluqs3O6lx.KumXu0vu7YuQAAIgXi/nk5B72..',
        'name' => 'Редактор',
        'role' => 'editor',
    ]);
    $insertUser->execute([
        'login' => 'student',
        'pass_hash' => '$2y$12$.bac2rMQuU6tXm988ldcsOyzLhXLbTnJEEABgkJvcN1UACLhLNGDG',
        'name' => 'Читатель',
        'role' => 'user',
    ]);

    $views = (int) $pdo->query('SELECT COUNT(*) FROM page_views')->fetchColumn();
    if ($views === 0) {
        $pdo->exec(
            "INSERT INTO page_views (path, viewed_at)
             SELECT '/index.php', NOW() - ((n * 5) || ' hours')::interval
             FROM generate_series(1, 18) AS n"
        );
    }
}
