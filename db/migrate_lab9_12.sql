-- Практикумы 9–12. Повторный запуск безопасен.
-- docker compose exec -T db psql -U admin -d svyatcy_db < db/migrate_lab9_12.sql

CREATE TABLE IF NOT EXISTS categories (
    code VARCHAR(50) PRIMARY KEY,
    title VARCHAR(120) NOT NULL
);

INSERT INTO categories (code, title) VALUES
    ('apostles', 'Апостолы'),
    ('martyrs', 'Мученики'),
    ('prophets', 'Пророки'),
    ('saints', 'Святители'),
    ('reverend', 'Преподобные'),
    ('holidays', 'Праздники')
ON CONFLICT (code) DO NOTHING;

ALTER TABLE events ADD COLUMN IF NOT EXISTS image_path VARCHAR(255);
ALTER TABLE events ADD COLUMN IF NOT EXISTS views_count INTEGER NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS admin_logs (
    id SERIAL PRIMARY KEY,
    user_id INTEGER,
    user_login VARCHAR(64) NOT NULL,
    action VARCHAR(64) NOT NULL,
    detail TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS page_views (
    id SERIAL PRIMARY KEY,
    path VARCHAR(120) NOT NULL,
    viewed_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

INSERT INTO users (login, pass_hash, name, role, is_active) VALUES
(
    'editor',
    '$2y$12$gJWfqanQaNIURnYOluqs3O6lx.KumXu0vu7YuQAAIgXi/nk5B72..',
    'Редактор',
    'editor',
    TRUE
),
(
    'student',
    '$2y$12$.bac2rMQuU6tXm988ldcsOyzLhXLbTnJEEABgkJvcN1UACLhLNGDG',
    'Читатель',
    'user',
    TRUE
)
ON CONFLICT (login) DO NOTHING;

INSERT INTO page_views (path, viewed_at)
SELECT '/index.php', NOW() - ((n * 5) || ' hours')::interval
FROM generate_series(1, 18) AS n
WHERE (SELECT COUNT(*) FROM page_views) = 0;
