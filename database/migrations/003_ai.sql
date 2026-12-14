-- 003_ai: per-museum settings (AI providers), guide knowledge, generated
-- narration, and the visitor guide's question log.

CREATE TABLE settings (
    museum_id INT UNSIGNED NOT NULL,
    name      VARCHAR(64) NOT NULL,
    value     TEXT NOT NULL,
    PRIMARY KEY (museum_id, name),
    CONSTRAINT fk_settings_museum FOREIGN KEY (museum_id) REFERENCES museums(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Approved facts the guide may use beyond the public description.
ALTER TABLE exhibit_translations
    ADD COLUMN knowledge TEXT NULL;

-- 'tts' marks narration generated from the exhibit text, so regenerating
-- replaces it without touching uploaded recordings.
ALTER TABLE media_assets
    ADD COLUMN source ENUM('upload','tts') NOT NULL DEFAULT 'upload';

CREATE TABLE guide_messages (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visitor_id BIGINT UNSIGNED NOT NULL,
    exhibit_id INT UNSIGNED NOT NULL,
    language   VARCHAR(8) NOT NULL DEFAULT 'en',
    question   TEXT NOT NULL,
    answer     TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_guide_visitor (visitor_id, exhibit_id, id),
    CONSTRAINT fk_guide_visitor FOREIGN KEY (visitor_id) REFERENCES visitors(id) ON DELETE CASCADE,
    CONSTRAINT fk_guide_exhibit FOREIGN KEY (exhibit_id) REFERENCES exhibits(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
