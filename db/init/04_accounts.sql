SET NAMES utf8mb4;
USE demo;
CREATE TABLE web_accounts (
    id_account INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(40) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','client','trainer') NOT NULL,
    id_client INT NULL UNIQUE,
    id_trainer INT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_account_client FOREIGN KEY (id_client) REFERENCES clients(id_client) ON DELETE CASCADE,
    CONSTRAINT fk_account_trainer FOREIGN KEY (id_trainer) REFERENCES trainers(id_trainer) ON DELETE CASCADE,
    CONSTRAINT chk_account_role CHECK (
        (role = 'admin' AND id_client IS NULL AND id_trainer IS NULL) OR
        (role = 'client' AND id_client IS NOT NULL AND id_trainer IS NULL) OR
        (role = 'trainer' AND id_client IS NULL AND id_trainer IS NOT NULL)
    )
);
-- Локальні демонстраційні облікові записи; паролі збережено як bcrypt.
INSERT INTO web_accounts (login, password_hash, role, id_client, id_trainer) VALUES
('admin', '$2y$12$2PpTxxn8lWFJpwg7CDoz6eoIcAhZAbzxvN3X3/U32F80pfdaPbV2C', 'admin', NULL, NULL),
('client', '$2y$12$LmGeQyqXqCEGFU5lfxhYnOY4kFWoWWm6GD3.OrCpNHKmzqWXnYXEG', 'client', 3, NULL),
('trainer', '$2y$12$3/oq.75wF9GCz/NeLNVM.OBesILDm5YyuWQun3dpthut5I0QMPKtm', 'trainer', NULL, 1);

-- Додаткове майбутнє заняття для демонстрації запису клієнта.
INSERT INTO classes (id_trainer, id_hall, name, start_time, duration_minutes, max_participants, status)
VALUES (1, 1, 'Йога — відкрите заняття', TIMESTAMP(CURRENT_DATE + INTERVAL 2 DAY, '18:00:00'), 60, 15, 'заплановано');
