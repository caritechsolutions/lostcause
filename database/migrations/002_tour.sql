-- 002_tour: visitor tour settings, quizzes, and anonymous visitor progress.

ALTER TABLE museums
    ADD COLUMN show_exhibit_list TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN score_display ENUM('always','quiz_end') NOT NULL DEFAULT 'always';

ALTER TABLE exhibits
    ADD COLUMN is_demo TINYINT(1) NOT NULL DEFAULT 0;

CREATE TABLE quiz_questions (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    exhibit_id INT UNSIGNED NOT NULL,
    type       ENUM('single','multiple') NOT NULL DEFAULT 'single',
    points     INT UNSIGNED NOT NULL DEFAULT 10,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_questions_exhibit (exhibit_id, sort_order),
    CONSTRAINT fk_questions_exhibit FOREIGN KEY (exhibit_id) REFERENCES exhibits(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quiz_question_translations (
    question_id INT UNSIGNED NOT NULL,
    language    VARCHAR(8) NOT NULL,
    prompt      TEXT NOT NULL,
    PRIMARY KEY (question_id, language),
    CONSTRAINT fk_qtrans_question FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quiz_options (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question_id INT UNSIGNED NOT NULL,
    is_correct  TINYINT(1) NOT NULL DEFAULT 0,
    sort_order  INT NOT NULL DEFAULT 0,
    KEY idx_options_question (question_id, sort_order),
    CONSTRAINT fk_options_question FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quiz_option_translations (
    option_id INT UNSIGNED NOT NULL,
    language  VARCHAR(8) NOT NULL,
    label     VARCHAR(255) NOT NULL DEFAULT '',
    PRIMARY KEY (option_id, language),
    CONSTRAINT fk_otrans_option FOREIGN KEY (option_id) REFERENCES quiz_options(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Visitors are anonymous: a random token in a cookie, stored here hashed.
CREATE TABLE visitors (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    museum_id    INT UNSIGNED NOT NULL,
    token_hash   CHAR(64) NOT NULL,
    language     VARCHAR(8) NOT NULL DEFAULT 'en',
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_seen_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_visitors_token (token_hash),
    CONSTRAINT fk_visitors_museum FOREIGN KEY (museum_id) REFERENCES museums(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE visitor_visits (
    visitor_id BIGINT UNSIGNED NOT NULL,
    exhibit_id INT UNSIGNED NOT NULL,
    visited_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (visitor_id, exhibit_id),
    CONSTRAINT fk_visits_visitor FOREIGN KEY (visitor_id) REFERENCES visitors(id) ON DELETE CASCADE,
    CONSTRAINT fk_visits_exhibit FOREIGN KEY (exhibit_id) REFERENCES exhibits(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One answer per visitor per question, so a score cannot be raised by retrying.
CREATE TABLE visitor_answers (
    visitor_id     BIGINT UNSIGNED NOT NULL,
    question_id    INT UNSIGNED NOT NULL,
    is_correct     TINYINT(1) NOT NULL,
    points_awarded INT UNSIGNED NOT NULL DEFAULT 0,
    answered_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (visitor_id, question_id),
    CONSTRAINT fk_answers_visitor FOREIGN KEY (visitor_id) REFERENCES visitors(id) ON DELETE CASCADE,
    CONSTRAINT fk_answers_question FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
