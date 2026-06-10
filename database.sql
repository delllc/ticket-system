CREATE DATABASE IF NOT EXISTS ticket_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ticket_system;

CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    email      VARCHAR(100) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    full_name  VARCHAR(100) NOT NULL,
    role       ENUM('user','admin') DEFAULT 'user',
    is_active  TINYINT(1)   DEFAULT 1,
    created_at DATETIME     DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    description TEXT,
    color       VARCHAR(7)   DEFAULT '#6366f1'
);

CREATE TABLE IF NOT EXISTS tickets (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    title         VARCHAR(200) NOT NULL,
    description   TEXT         NOT NULL,
    status        ENUM('open','in_progress','resolved','closed') DEFAULT 'open',
    priority      ENUM('low','medium','high','critical')         DEFAULT 'medium',
    status_reason TEXT         DEFAULT NULL,
    category_id   INT          DEFAULT NULL,
    user_id       INT          NOT NULL,
    assigned_to   INT          DEFAULT NULL,
    created_at    DATETIME     DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS ticket_comments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id   INT      NOT NULL,
    user_id     INT      NOT NULL,
    comment     TEXT     NOT NULL,
    is_internal TINYINT(1) DEFAULT 0,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS ticket_status_log (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id  INT         NOT NULL,
    changed_by INT         NOT NULL,
    old_status VARCHAR(20) NOT NULL,
    new_status VARCHAR(20) NOT NULL,
    reason     TEXT        NOT NULL,
    changed_at DATETIME    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id)  REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id)   ON DELETE CASCADE
);

INSERT INTO categories (name, description, color) VALUES
('Техническая проблема', 'Проблемы с оборудованием или ПО', '#ef4444'),
('Вопрос',              'Общие вопросы',                    '#3b82f6'),
('Запрос на доработку', 'Новый функционал',                 '#8b5cf6'),
('Прочее',              'Иные обращения',                   '#6b7280');

-- Пароль: password
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin',    'admin@example.com', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Администратор', 'admin'),
('testuser', 'user@example.com',  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Тест Юзер',     'user');
