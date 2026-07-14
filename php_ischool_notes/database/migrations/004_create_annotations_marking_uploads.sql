BEGIN;

CREATE TABLE IF NOT EXISTS annotations (
    id BIGSERIAL PRIMARY KEY,
    target_type VARCHAR(80) NOT NULL,
    target_id BIGINT NOT NULL,
    author_id BIGINT NOT NULL REFERENCES users(id),
    layer VARCHAR(40) NOT NULL,
    tool VARCHAR(40) NOT NULL,
    annotation_data JSONB NOT NULL DEFAULT '{}',
    style JSONB NOT NULL DEFAULT '{}',
    sequence INT NOT NULL DEFAULT 1,
    is_voided BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE(target_type, target_id, layer, sequence)
);

CREATE TABLE IF NOT EXISTS teacher_feedback (
    id BIGSERIAL PRIMARY KEY,
    target_type VARCHAR(80) NOT NULL,
    target_id BIGINT NOT NULL,
    teacher_id BIGINT NOT NULL REFERENCES users(id),
    student_id BIGINT NOT NULL REFERENCES users(id),
    comment TEXT,
    voice_feedback_path VARCHAR(255),
    rubric JSONB NOT NULL DEFAULT '{}',
    visible_to_student BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS grades (
    id BIGSERIAL PRIMARY KEY,
    target_type VARCHAR(80) NOT NULL,
    target_id BIGINT NOT NULL,
    student_id BIGINT NOT NULL REFERENCES users(id),
    teacher_id BIGINT NOT NULL REFERENCES users(id),
    score NUMERIC(7,2) NOT NULL,
    max_score NUMERIC(7,2) NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'draft',
    rubric_breakdown JSONB NOT NULL DEFAULT '{}',
    feedback_id BIGINT REFERENCES teacher_feedback(id) ON DELETE SET NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE(target_type, target_id, student_id)
);

CREATE TABLE IF NOT EXISTS attachments (
    id BIGSERIAL PRIMARY KEY,
    target_type VARCHAR(80) NOT NULL,
    target_id BIGINT NOT NULL,
    uploaded_by BIGINT NOT NULL REFERENCES users(id),
    storage_path VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    mime_type VARCHAR(120),
    size_bytes BIGINT NOT NULL DEFAULT 0,
    metadata JSONB NOT NULL DEFAULT '{}',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS reading_progress (
    id BIGSERIAL PRIMARY KEY,
    student_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    subject_id BIGINT NOT NULL REFERENCES subjects(id) ON DELETE CASCADE,
    chapter_id BIGINT REFERENCES chapters(id) ON DELETE CASCADE,
    topic_id BIGINT REFERENCES topics(id) ON DELETE CASCADE,
    note_id BIGINT REFERENCES notes(id) ON DELETE CASCADE,
    completion_percent SMALLINT NOT NULL DEFAULT 0 CHECK (completion_percent BETWEEN 0 AND 100),
    last_position JSONB NOT NULL DEFAULT '{}',
    time_spent_seconds INT NOT NULL DEFAULT 0,
    last_read_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE(student_id, subject_id, chapter_id, topic_id, note_id)
);

CREATE INDEX IF NOT EXISTS idx_annotations_target_layer ON annotations(target_type, target_id, layer);
CREATE INDEX IF NOT EXISTS idx_annotations_author ON annotations(author_id, created_at);
CREATE INDEX IF NOT EXISTS idx_teacher_feedback_target ON teacher_feedback(target_type, target_id);
CREATE INDEX IF NOT EXISTS idx_attachments_target ON attachments(target_type, target_id);

COMMIT;
