BEGIN;

CREATE TABLE IF NOT EXISTS learning_groups (
    id BIGSERIAL PRIMARY KEY,
    senior_level SMALLINT NOT NULL CHECK (senior_level BETWEEN 1 AND 6),
    stream VARCHAR(80) NOT NULL,
    display_name VARCHAR(160) NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'active',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE(senior_level, stream)
);

CREATE TABLE IF NOT EXISTS student_learning_groups (
    student_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    learning_group_id BIGINT NOT NULL REFERENCES learning_groups(id) ON DELETE CASCADE,
    status VARCHAR(30) NOT NULL DEFAULT 'active',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    PRIMARY KEY (student_id, learning_group_id)
);

CREATE TABLE IF NOT EXISTS teacher_class_subjects (
    id BIGSERIAL PRIMARY KEY,
    teacher_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    subject_id BIGINT NOT NULL REFERENCES subjects(id) ON DELETE CASCADE,
    learning_group_id BIGINT NOT NULL REFERENCES learning_groups(id) ON DELETE CASCADE,
    status VARCHAR(30) NOT NULL DEFAULT 'active',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE(teacher_id, subject_id, learning_group_id)
);

ALTER TABLE notes
    ADD COLUMN IF NOT EXISTS learning_group_id BIGINT REFERENCES learning_groups(id) ON DELETE SET NULL;

ALTER TABLE assignments
    ADD COLUMN IF NOT EXISTS learning_group_id BIGINT REFERENCES learning_groups(id) ON DELETE SET NULL;

ALTER TABLE exams
    ADD COLUMN IF NOT EXISTS learning_group_id BIGINT REFERENCES learning_groups(id) ON DELETE SET NULL;

ALTER TABLE activities
    ADD COLUMN IF NOT EXISTS learning_group_id BIGINT REFERENCES learning_groups(id) ON DELETE SET NULL;

CREATE INDEX IF NOT EXISTS idx_learning_groups_level_stream ON learning_groups(senior_level, stream);
CREATE INDEX IF NOT EXISTS idx_student_learning_groups_group ON student_learning_groups(learning_group_id, status);
CREATE INDEX IF NOT EXISTS idx_teacher_class_subjects_teacher ON teacher_class_subjects(teacher_id, status);
CREATE INDEX IF NOT EXISTS idx_teacher_class_subjects_group_subject ON teacher_class_subjects(learning_group_id, subject_id);
CREATE INDEX IF NOT EXISTS idx_notes_learning_group_subject ON notes(learning_group_id, subject_id);
CREATE INDEX IF NOT EXISTS idx_assignments_learning_group_subject ON assignments(learning_group_id, subject_id);
CREATE INDEX IF NOT EXISTS idx_exams_learning_group_subject ON exams(learning_group_id, subject_id);

COMMIT;
