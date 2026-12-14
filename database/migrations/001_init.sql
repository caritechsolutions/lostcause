-- 001_init: museums, admin users, exhibits, translations, media.
-- Every content table carries museum_id (directly or via its exhibit) so one
-- codebase can serve many museums.

CREATE TABLE museums (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name             VARCHAR(190) NOT NULL,
    public_url       VARCHAR(255) NOT NULL DEFAULT '',
    default_language VARCHAR(8)   NOT NULL DEFAULT 'en',
    languages        VARCHAR(190) NOT NULL DEFAULT 'en,es',
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    museum_id     INT UNSIGNED NOT NULL,
    email         VARCHAR(190) NOT NULL,
    name          VARCHAR(190) NOT NULL DEFAULT '',
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','editor') NOT NULL DEFAULT 'admin',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email),
    CONSTRAINT fk_users_museum FOREIGN KEY (museum_id) REFERENCES museums(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip           VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_attempts_ip_time (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE exhibits (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    museum_id  INT UNSIGNED NOT NULL,
    code       VARCHAR(16)  NOT NULL,
    location   VARCHAR(190) NOT NULL DEFAULT '',
    sort_order INT NOT NULL DEFAULT 0,
    status     ENUM('draft','published') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_exhibits_code (code),
    KEY idx_exhibits_museum (museum_id, sort_order),
    CONSTRAINT fk_exhibits_museum FOREIGN KEY (museum_id) REFERENCES museums(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE exhibit_translations (
    exhibit_id  INT UNSIGNED NOT NULL,
    language    VARCHAR(8)   NOT NULL,
    title       VARCHAR(190) NOT NULL DEFAULT '',
    description TEXT NOT NULL,
    PRIMARY KEY (exhibit_id, language),
    CONSTRAINT fk_translations_exhibit FOREIGN KEY (exhibit_id) REFERENCES exhibits(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE media_assets (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    exhibit_id INT UNSIGNED NOT NULL,
    type       ENUM('video','image','audio') NOT NULL,
    language   VARCHAR(8) NULL,
    caption    VARCHAR(255) NOT NULL DEFAULT '',
    file_path  VARCHAR(255) NOT NULL,
    mime       VARCHAR(100) NOT NULL,
    size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_media_exhibit (exhibit_id, sort_order),
    CONSTRAINT fk_media_exhibit FOREIGN KEY (exhibit_id) REFERENCES exhibits(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
