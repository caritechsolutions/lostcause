-- 004_redesign: visitor profile, map pins, extra exhibit text, and
-- museum-wide guide questions.

-- Anonymous answers to "Tell us about yourself", for museum statistics.
ALTER TABLE visitors
    ADD COLUMN country CHAR(2) NULL,
    ADD COLUMN age_group VARCHAR(16) NULL,
    ADD COLUMN gender VARCHAR(16) NULL,
    ADD COLUMN profile_done TINYINT(1) NOT NULL DEFAULT 0;

-- more_info: extra text for the exhibit's "More Info" tab.
-- suggestions: questions offered on the guide screen, one per line.
ALTER TABLE exhibit_translations
    ADD COLUMN more_info TEXT NULL,
    ADD COLUMN suggestions TEXT NULL;

-- Pin position on the floor plan, as a percentage from the top-left corner.
ALTER TABLE exhibits
    ADD COLUMN map_x DECIMAL(5,2) NULL,
    ADD COLUMN map_y DECIMAL(5,2) NULL;

-- A guide question with no exhibit is a question about the whole museum.
ALTER TABLE guide_messages
    MODIFY exhibit_id INT UNSIGNED NULL;
