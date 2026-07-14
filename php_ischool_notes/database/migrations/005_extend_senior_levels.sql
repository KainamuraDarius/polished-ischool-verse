BEGIN;

ALTER TABLE chapters
    DROP CONSTRAINT IF EXISTS chapters_form_level_check;

ALTER TABLE chapters
    ADD CONSTRAINT chapters_form_level_check
    CHECK (form_level BETWEEN 1 AND 6);

COMMIT;
