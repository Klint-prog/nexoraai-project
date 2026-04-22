-- =============================================================
--  init.sql — Inicialização do banco NexoraAI (MariaDB)
--  Executado automaticamente na primeira criação do container
-- =============================================================

CREATE DATABASE IF NOT EXISTS nexoraai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nexoraai;

-- Tabela de usuários (espelho da estrutura SQLite)
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(80)  NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    name       VARCHAR(120) NOT NULL DEFAULT '',
    active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_active   (active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de histórico de análises (futura v1.1)
CREATE TABLE IF NOT EXISTS analysis_history (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT          NOT NULL,
    specialist_id VARCHAR(40)  NOT NULL,
    query         TEXT         NOT NULL,
    response      LONGTEXT,
    provider      VARCHAR(20),
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user    (user_id),
    INDEX idx_created (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de sessões OpenClaw (futura v1.2)
CREATE TABLE IF NOT EXISTS openclaw_sessions (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    session_token VARCHAR(128) NOT NULL UNIQUE,
    user_id       INT          NOT NULL,
    agent_id      VARCHAR(40)  NOT NULL,
    context       LONGTEXT,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at    DATETIME,
    INDEX idx_token   (session_token),
    INDEX idx_user    (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
