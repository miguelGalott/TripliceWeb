-- ═══════════════════════════════════════════════════════
-- Melodia — Schema MySQL (melodia_db)
-- Execute este arquivo uma vez para criar todas as tabelas.
-- ═══════════════════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS melodia_db DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE melodia_db;

-- 1. Usuários
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL,
    email      VARCHAR(100) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insere usuário padrão (id=1) para uso single-user / desenvolvimento
INSERT IGNORE INTO users (id, username, email) VALUES (1, 'Melodia', 'user@melodia.local');

-- 2. Músicas (tracks)
CREATE TABLE IF NOT EXISTS tracks (
    id           VARCHAR(100) PRIMARY KEY,
    title        VARCHAR(255) NOT NULL,
    artist       VARCHAR(255) DEFAULT 'Desconhecido',
    album        VARCHAR(255),
    genre        VARCHAR(100),
    cover_url    TEXT,
    preview_url  TEXT,
    download_url TEXT,
    duration     INT DEFAULT 0,
    source       VARCHAR(50) DEFAULT 'custom',
    file_name    VARCHAR(255),
    file_size    BIGINT,
    file_path    TEXT,          -- caminho no servidor após upload
    can_download BOOLEAN DEFAULT FALSE,
    added_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Playlists
CREATE TABLE IF NOT EXISTS playlists (
    id          VARCHAR(100) PRIMARY KEY,
    user_id     INT NOT NULL,
    name        VARCHAR(100) NOT NULL,
    emoji       VARCHAR(10) DEFAULT '🎵',
    description TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 4. Relação Playlists <-> Músicas
CREATE TABLE IF NOT EXISTS playlist_tracks (
    playlist_id VARCHAR(100) NOT NULL,
    track_id    VARCHAR(100) NOT NULL,
    added_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (playlist_id, track_id),
    FOREIGN KEY (playlist_id) REFERENCES playlists(id) ON DELETE CASCADE,
    FOREIGN KEY (track_id)    REFERENCES tracks(id)    ON DELETE CASCADE
);

-- 5. Curtidas
CREATE TABLE IF NOT EXISTS liked_tracks (
    user_id  INT          NOT NULL,
    track_id VARCHAR(100) NOT NULL,
    liked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, track_id),
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (track_id) REFERENCES tracks(id) ON DELETE CASCADE
);

-- 6. Downloads
CREATE TABLE IF NOT EXISTS user_downloads (
    user_id       INT          NOT NULL,
    track_id      VARCHAR(100) NOT NULL,
    downloaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, track_id),
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (track_id) REFERENCES tracks(id) ON DELETE CASCADE
);
