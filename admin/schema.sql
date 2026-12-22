-- Схема базы данных админки.
-- Файл рассчитан на импорт в уже созданную базу данных на хостинге
-- (в phpMyAdmin выберите нужную базу и импортируйте этот файл).
--
-- Для локального запуска при необходимости раскомментируйте строки ниже:
-- CREATE DATABASE IF NOT EXISTS videocontrol_ai_site CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE videocontrol_ai_site;

CREATE TABLE IF NOT EXISTS site_settings (
    id TINYINT UNSIGNED PRIMARY KEY,
    phone VARCHAR(40) NOT NULL,
    email VARCHAR(254) NOT NULL DEFAULT 'info@videocontrol-ai.ru'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO site_settings (id, phone, email)
VALUES (1, '+7 (800) 555-35-35', 'info@videocontrol-ai.ru');

CREATE TABLE IF NOT EXISTS site_admin (
    id TINYINT UNSIGNED PRIMARY KEY,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    email VARCHAR(254) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'in_progress', 'closed') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    manager VARCHAR(120) NOT NULL DEFAULT '',
    note TEXT NULL,
    source ENUM('contact', 'brief') NOT NULL DEFAULT 'contact'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS page_revisions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    page_file VARCHAR(160) NOT NULL,
    note VARCHAR(160) NOT NULL DEFAULT '',
    html LONGTEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_page_revisions_file (page_file, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS request_status_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id BIGINT UNSIGNED NOT NULL,
    old_status VARCHAR(30) NOT NULL DEFAULT '',
    new_status VARCHAR(30) NOT NULL,
    changed_by VARCHAR(60) NOT NULL DEFAULT 'admin',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_request_history_request (request_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_audit_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_login VARCHAR(60) NOT NULL DEFAULT 'admin',
    action VARCHAR(80) NOT NULL,
    details VARCHAR(500) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_created (created_at, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_chrome (
    id TINYINT UNSIGNED PRIMARY KEY,
    settings_json LONGTEXT NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
