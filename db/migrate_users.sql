-- Миграция для уже существующего volume БД (если init.sql не перезапускался).
-- Применение: docker compose exec -T db psql -U admin -d svyatcy_db < db/migrate_users.sql

CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    login VARCHAR(64) NOT NULL UNIQUE,
    pass_hash VARCHAR(255) NOT NULL,
    name VARCHAR(120) NOT NULL DEFAULT '',
    role VARCHAR(32) NOT NULL DEFAULT 'admin',
    is_active BOOLEAN NOT NULL DEFAULT TRUE
);

INSERT INTO users (login, pass_hash, name, role, is_active)
VALUES (
    'admin',
    '$2y$12$nr.w7pAVDF5iQVrPYdR8W.M402Exiy7Ya/siTLSe23PJIEFbEhADi',
    'Administrator',
    'admin',
    TRUE
)
ON CONFLICT (login) DO UPDATE
SET pass_hash = EXCLUDED.pass_hash,
    name = EXCLUDED.name,
    role = EXCLUDED.role,
    is_active = EXCLUDED.is_active;
