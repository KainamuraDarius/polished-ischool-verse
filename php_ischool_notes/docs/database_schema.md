# PostgreSQL Database Schema

This schema is for **Module B only**.

Database:

```text
ischool_notes_php
```

## Tables

### roles

```sql
CREATE TABLE roles (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
```

Seed roles:

```text
student
teacher
admin
```

### users

```sql
CREATE TABLE users (
    id BIGSERIAL PRIMARY KEY,
    role_id BIGINT NOT NULL REFERENCES roles(id),
    school_login_id VARCHAR(80) NOT NULL UNIQUE,
    full_name VARCHAR(180) NOT NULL,
    email VARCHAR(180) UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'active',
    last_login_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_users_role_id ON users(role_id);
CREATE INDEX idx_users_status ON users(status);
```

Examples:

```text
25-17442 -> student, Senior Two East
25-17443 -> student, Senior Two West
T-1001   -> teacher
```

### subjects

```sql
CREATE TABLE subjects (
    id BIGSERIAL PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(180) NOT NULL,
    department VARCHAR(120),
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
```

Examples:

```text
BIO - Biology
CHEM - Chemistry
PHY - Physics
MATH - Mathematics
ENG - English
```

### chapters

```sql
CREATE TABLE chapters (
    id BIGSERIAL PRIMARY KEY,
    subject_id BIGINT NOT NULL REFERENCES subjects(id) ON DELETE CASCADE,
    form_level SMALLINT NOT NULL CHECK (form_level BETWEEN 1 AND 6),
    title VARCHAR(180) NOT NULL,
    term VARCHAR(40),
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_chapters_subject_form ON chapters(subject_id, form_level);
```

### topics

```sql
CREATE TABLE topics (
    id BIGSERIAL PRIMARY KEY,
    chapter_id BIGINT NOT NULL REFERENCES chapters(id) ON DELETE CASCADE,
    title VARCHAR(180) NOT NULL,
    objectives JSONB NOT NULL DEFAULT '[]',
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_topics_chapter_order ON topics(chapter_id, sort_order);
```

### notes

```sql
CREATE TABLE notes (
    id BIGSERIAL PRIMARY KEY,
    student_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    subject_id BIGINT NOT NULL REFERENCES subjects(id),
    chapter_id BIGINT REFERENCES chapters(id),
    topic_id BIGINT REFERENCES topics(id),
    title VARCHAR(180) NOT NULL,
    content JSONB NOT NULL DEFAULT '{}',
    bookmarks JSONB NOT NULL DEFAULT '[]',
    is_archived BOOLEAN NOT NULL DEFAULT FALSE,
    current_version INT NOT NULL DEFAULT 1,
    last_saved_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_notes_student_subject ON notes(student_id, subject_id);
CREATE INDEX idx_notes_topic ON notes(topic_id);
CREATE INDEX idx_notes_last_saved ON notes(last_saved_at);
```

### note_versions

```sql
CREATE TABLE note_versions (
    id BIGSERIAL PRIMARY KEY,
    note_id BIGINT NOT NULL REFERENCES notes(id) ON DELETE CASCADE,
    created_by BIGINT REFERENCES users(id),
    version_number INT NOT NULL,
    content JSONB NOT NULL DEFAULT '{}',
    reason VARCHAR(50) NOT NULL DEFAULT 'manual',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE(note_id, version_number)
);
```

### assignments

```sql
CREATE TABLE assignments (
    id BIGSERIAL PRIMARY KEY,
    teacher_id BIGINT NOT NULL REFERENCES users(id),
    subject_id BIGINT NOT NULL REFERENCES subjects(id),
    chapter_id BIGINT REFERENCES chapters(id),
    topic_id BIGINT REFERENCES topics(id),
    title VARCHAR(180) NOT NULL,
    instructions JSONB NOT NULL DEFAULT '{}',
    available_from TIMESTAMPTZ,
    due_at TIMESTAMPTZ,
    status VARCHAR(30) NOT NULL DEFAULT 'draft',
    allow_late_submissions BOOLEAN NOT NULL DEFAULT FALSE,
    grading_schema JSONB NOT NULL DEFAULT '{}',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_assignments_subject_status ON assignments(subject_id, status);
CREATE INDEX idx_assignments_due_at ON assignments(due_at);
```

### assignment_questions

```sql
CREATE TABLE assignment_questions (
    id BIGSERIAL PRIMARY KEY,
    assignment_id BIGINT NOT NULL REFERENCES assignments(id) ON DELETE CASCADE,
    prompt JSONB NOT NULL DEFAULT '{}',
    sort_order INT NOT NULL DEFAULT 0,
    max_score NUMERIC(7,2) NOT NULL DEFAULT 0,
    settings JSONB NOT NULL DEFAULT '{}',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_assignment_questions_order ON assignment_questions(assignment_id, sort_order);
```

### student_answers

```sql
CREATE TABLE student_answers (
    id BIGSERIAL PRIMARY KEY,
    assignment_id BIGINT NOT NULL REFERENCES assignments(id) ON DELETE CASCADE,
    question_id BIGINT NOT NULL REFERENCES assignment_questions(id) ON DELETE CASCADE,
    student_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    content JSONB NOT NULL DEFAULT '{}',
    canvas_state JSONB NOT NULL DEFAULT '{}',
    autosave_revision INT NOT NULL DEFAULT 0,
    status VARCHAR(30) NOT NULL DEFAULT 'draft',
    submitted_at TIMESTAMPTZ,
    locked_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE(question_id, student_id)
);

CREATE INDEX idx_student_answers_student_status ON student_answers(student_id, status);
CREATE INDEX idx_student_answers_assignment ON student_answers(assignment_id);
```

### activities

```sql
CREATE TABLE activities (
    id BIGSERIAL PRIMARY KEY,
    teacher_id BIGINT NOT NULL REFERENCES users(id),
    subject_id BIGINT NOT NULL REFERENCES subjects(id),
    chapter_id BIGINT REFERENCES chapters(id),
    topic_id BIGINT REFERENCES topics(id),
    title VARCHAR(180) NOT NULL,
    brief JSONB NOT NULL DEFAULT '{}',
    due_at TIMESTAMPTZ,
    status VARCHAR(30) NOT NULL DEFAULT 'draft',
    allow_groups BOOLEAN NOT NULL DEFAULT TRUE,
    rubric JSONB NOT NULL DEFAULT '{}',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
```

### activity_submissions

```sql
CREATE TABLE activity_submissions (
    id BIGSERIAL PRIMARY KEY,
    activity_id BIGINT NOT NULL REFERENCES activities(id) ON DELETE CASCADE,
    student_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    group_key VARCHAR(80),
    title VARCHAR(180),
    content JSONB NOT NULL DEFAULT '{}',
    status VARCHAR(30) NOT NULL DEFAULT 'draft',
    submitted_at TIMESTAMPTZ,
    locked_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_activity_submissions_activity_student ON activity_submissions(activity_id, student_id);
```

### exams

```sql
CREATE TABLE exams (
    id BIGSERIAL PRIMARY KEY,
    teacher_id BIGINT NOT NULL REFERENCES users(id),
    subject_id BIGINT NOT NULL REFERENCES subjects(id),
    chapter_id BIGINT REFERENCES chapters(id),
    topic_id BIGINT REFERENCES topics(id),
    title VARCHAR(180) NOT NULL,
    instructions JSONB NOT NULL DEFAULT '{}',
    starts_at TIMESTAMPTZ,
    ends_at TIMESTAMPTZ,
    duration_minutes INT NOT NULL DEFAULT 60,
    status VARCHAR(30) NOT NULL DEFAULT 'draft',
    randomize_questions BOOLEAN NOT NULL DEFAULT TRUE,
    fullscreen_required BOOLEAN NOT NULL DEFAULT TRUE,
    rules JSONB NOT NULL DEFAULT '{}',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_exams_subject_status ON exams(subject_id, status);
```

### exam_questions

```sql
CREATE TABLE exam_questions (
    id BIGSERIAL PRIMARY KEY,
    exam_id BIGINT NOT NULL REFERENCES exams(id) ON DELETE CASCADE,
    prompt JSONB NOT NULL DEFAULT '{}',
    sort_order INT NOT NULL DEFAULT 0,
    max_score NUMERIC(7,2) NOT NULL DEFAULT 0,
    settings JSONB NOT NULL DEFAULT '{}',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
```

### exam_answers

```sql
CREATE TABLE exam_answers (
    id BIGSERIAL PRIMARY KEY,
    exam_id BIGINT NOT NULL REFERENCES exams(id) ON DELETE CASCADE,
    question_id BIGINT NOT NULL REFERENCES exam_questions(id) ON DELETE CASCADE,
    student_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    content JSONB NOT NULL DEFAULT '{}',
    annotation_snapshot JSONB NOT NULL DEFAULT '{}',
    autosave_revision INT NOT NULL DEFAULT 0,
    status VARCHAR(30) NOT NULL DEFAULT 'in_progress',
    started_at TIMESTAMPTZ,
    submitted_at TIMESTAMPTZ,
    locked_at TIMESTAMPTZ,
    saved_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE(question_id, student_id)
);

CREATE INDEX idx_exam_answers_student_status ON exam_answers(student_id, status);
```

### annotations

```sql
CREATE TABLE annotations (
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

CREATE INDEX idx_annotations_target_layer ON annotations(target_type, target_id, layer);
CREATE INDEX idx_annotations_author ON annotations(author_id, created_at);
```

Allowed layers:

```text
original
student
teacher
teacher_comment
```

### teacher_feedback

```sql
CREATE TABLE teacher_feedback (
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

CREATE INDEX idx_teacher_feedback_target ON teacher_feedback(target_type, target_id);
```

### grades

```sql
CREATE TABLE grades (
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
```

### attachments

```sql
CREATE TABLE attachments (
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

CREATE INDEX idx_attachments_target ON attachments(target_type, target_id);
```

### reading_progress

```sql
CREATE TABLE reading_progress (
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
```

## Transaction Rules

Use transactions for:

- submitting assignment answers
- submitting activities
- auto-submitting exams
- saving teacher feedback and grade together
- appending annotation and updating target save timestamp

## JSONB Usage

Use JSONB for:

- rich editor content
- bookmarks
- assignment prompts
- exam prompts
- annotation stroke data
- style data
- rubric data
- reading position
