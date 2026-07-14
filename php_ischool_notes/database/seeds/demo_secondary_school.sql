BEGIN;

INSERT INTO roles (name)
VALUES ('student'), ('teacher'), ('admin')
ON CONFLICT (name) DO NOTHING;

INSERT INTO users (role_id, school_login_id, full_name, email, password_hash)
SELECT roles.id, 'T-1001', 'Demo Biology Teacher', 'teacher@smacon.local', '$2y$12$GZtKYvQ0nY8eZZJVR6uAYuELlqh7lwYA2xnpHDpdJmeL6cKii1Wkm'
FROM roles
WHERE roles.name = 'teacher'
ON CONFLICT (school_login_id) DO UPDATE SET
    full_name = EXCLUDED.full_name,
    email = EXCLUDED.email,
    password_hash = EXCLUDED.password_hash,
    updated_at = NOW();

INSERT INTO users (role_id, school_login_id, full_name, email, password_hash)
SELECT roles.id, '25-17442', 'Demo East Student', 'student@smacon.local', '$2y$12$70r.J2yO1fvCCNQM4AdUOOA0g8vzixjT1Da67Y8Zjky6rx3wNNlHq'
FROM roles
WHERE roles.name = 'student'
ON CONFLICT (school_login_id) DO UPDATE SET
    full_name = EXCLUDED.full_name,
    email = EXCLUDED.email,
    password_hash = EXCLUDED.password_hash,
    updated_at = NOW();

INSERT INTO users (role_id, school_login_id, full_name, email, password_hash)
SELECT roles.id, '25-17443', 'Demo West Student', 'student.west@smacon.local', '$2y$12$70r.J2yO1fvCCNQM4AdUOOA0g8vzixjT1Da67Y8Zjky6rx3wNNlHq'
FROM roles
WHERE roles.name = 'student'
ON CONFLICT (school_login_id) DO UPDATE SET
    full_name = EXCLUDED.full_name,
    email = EXCLUDED.email,
    password_hash = EXCLUDED.password_hash,
    updated_at = NOW();

INSERT INTO subjects (code, name, department)
VALUES ('BIO', 'Biology', 'Sciences')
ON CONFLICT (code) DO UPDATE SET name = EXCLUDED.name, department = EXCLUDED.department, updated_at = NOW();

INSERT INTO learning_groups (senior_level, stream, display_name)
VALUES
    (2, 'West', 'Senior Two West'),
    (2, 'East', 'Senior Two East'),
    (4, 'North', 'Senior Four North'),
    (5, 'Sciences', 'Senior Five Sciences')
ON CONFLICT (senior_level, stream) DO UPDATE SET
    display_name = EXCLUDED.display_name,
    status = 'active',
    updated_at = NOW();

UPDATE student_learning_groups
SET status = 'inactive'
FROM users student
WHERE student_learning_groups.student_id = student.id
  AND student.school_login_id IN ('25-17442', '25-17443');

INSERT INTO student_learning_groups (student_id, learning_group_id)
SELECT student.id, learning_groups.id
FROM users student
INNER JOIN roles ON roles.id = student.role_id
INNER JOIN learning_groups ON learning_groups.display_name = 'Senior Two East'
WHERE roles.name = 'student'
  AND student.school_login_id = '25-17442'
ON CONFLICT (student_id, learning_group_id) DO UPDATE SET
    status = 'active';

INSERT INTO student_learning_groups (student_id, learning_group_id)
SELECT student.id, learning_groups.id
FROM users student
INNER JOIN roles ON roles.id = student.role_id
INNER JOIN learning_groups ON learning_groups.display_name = 'Senior Two West'
WHERE roles.name = 'student'
  AND student.school_login_id = '25-17443'
ON CONFLICT (student_id, learning_group_id) DO UPDATE SET
    status = 'active';

WITH demo_accounts AS (
    SELECT main_student.id AS main_student_id,
           old_student.id AS old_student_id
    FROM users main_student
    INNER JOIN users old_student ON old_student.school_login_id = '25-17443'
    WHERE main_student.school_login_id = '25-17442'
),
east_teacher_notes AS (
    SELECT notes.id
    FROM notes
    INNER JOIN demo_accounts ON notes.student_id = demo_accounts.old_student_id
    INNER JOIN learning_groups ON learning_groups.id = notes.learning_group_id
    WHERE learning_groups.display_name = 'Senior Two East'
      AND notes.is_archived = FALSE
      AND EXISTS (
          SELECT 1
          FROM note_versions
          WHERE note_versions.note_id = notes.id
            AND note_versions.version_number = 1
            AND note_versions.created_by <> notes.student_id
      )
)
UPDATE reading_progress
SET student_id = demo_accounts.main_student_id,
    updated_at = NOW()
FROM demo_accounts, east_teacher_notes
WHERE reading_progress.student_id = demo_accounts.old_student_id
  AND reading_progress.note_id = east_teacher_notes.id;

WITH demo_accounts AS (
    SELECT main_student.id AS main_student_id,
           old_student.id AS old_student_id
    FROM users main_student
    INNER JOIN users old_student ON old_student.school_login_id = '25-17443'
    WHERE main_student.school_login_id = '25-17442'
)
UPDATE notes
SET student_id = demo_accounts.main_student_id,
    updated_at = NOW()
FROM demo_accounts, learning_groups
WHERE notes.student_id = demo_accounts.old_student_id
  AND notes.learning_group_id = learning_groups.id
  AND learning_groups.display_name = 'Senior Two East'
  AND notes.is_archived = FALSE
  AND EXISTS (
      SELECT 1
      FROM note_versions
      WHERE note_versions.note_id = notes.id
        AND note_versions.version_number = 1
        AND note_versions.created_by <> notes.student_id
  );

INSERT INTO teacher_class_subjects (teacher_id, subject_id, learning_group_id)
SELECT teacher.id, subjects.id, learning_groups.id
FROM users teacher
INNER JOIN roles ON roles.id = teacher.role_id
INNER JOIN subjects ON subjects.code = 'BIO'
INNER JOIN learning_groups ON learning_groups.display_name IN (
    'Senior Two West',
    'Senior Two East',
    'Senior Four North',
    'Senior Five Sciences'
)
WHERE roles.name = 'teacher'
  AND teacher.school_login_id = 'T-1001'
ON CONFLICT (teacher_id, subject_id, learning_group_id) DO UPDATE SET
    status = 'active',
    updated_at = NOW();

WITH ranked AS (
    SELECT chapters.id,
           ROW_NUMBER() OVER (
               PARTITION BY chapters.subject_id, chapters.form_level, chapters.title
               ORDER BY chapters.id
           ) AS row_number
    FROM chapters
    INNER JOIN subjects ON subjects.id = chapters.subject_id
    WHERE subjects.code = 'BIO'
      AND chapters.form_level = 2
      AND chapters.title = 'Nutrition in Plants'
)
DELETE FROM notes
WHERE notes.chapter_id IN (
    SELECT ranked.id FROM ranked WHERE ranked.row_number > 1
);

WITH ranked AS (
    SELECT chapters.id,
           ROW_NUMBER() OVER (
               PARTITION BY chapters.subject_id, chapters.form_level, chapters.title
               ORDER BY chapters.id
           ) AS row_number
    FROM chapters
    INNER JOIN subjects ON subjects.id = chapters.subject_id
    WHERE subjects.code = 'BIO'
      AND chapters.form_level = 2
      AND chapters.title = 'Nutrition in Plants'
)
DELETE FROM assignments
WHERE assignments.chapter_id IN (
    SELECT ranked.id FROM ranked WHERE ranked.row_number > 1
);

WITH ranked AS (
    SELECT chapters.id,
           ROW_NUMBER() OVER (
               PARTITION BY chapters.subject_id, chapters.form_level, chapters.title
               ORDER BY chapters.id
           ) AS row_number
    FROM chapters
    INNER JOIN subjects ON subjects.id = chapters.subject_id
    WHERE subjects.code = 'BIO'
      AND chapters.form_level = 2
      AND chapters.title = 'Nutrition in Plants'
)
DELETE FROM exams
WHERE exams.chapter_id IN (
    SELECT ranked.id FROM ranked WHERE ranked.row_number > 1
);

WITH ranked AS (
    SELECT chapters.id,
           ROW_NUMBER() OVER (
               PARTITION BY chapters.subject_id, chapters.form_level, chapters.title
               ORDER BY chapters.id
           ) AS row_number
    FROM chapters
    INNER JOIN subjects ON subjects.id = chapters.subject_id
    WHERE subjects.code = 'BIO'
      AND chapters.form_level = 2
      AND chapters.title = 'Nutrition in Plants'
)
DELETE FROM activities
WHERE activities.chapter_id IN (
    SELECT ranked.id FROM ranked WHERE ranked.row_number > 1
);

WITH ranked AS (
    SELECT chapters.id,
           ROW_NUMBER() OVER (
               PARTITION BY chapters.subject_id, chapters.form_level, chapters.title
               ORDER BY chapters.id
           ) AS row_number
    FROM chapters
    INNER JOIN subjects ON subjects.id = chapters.subject_id
    WHERE subjects.code = 'BIO'
      AND chapters.form_level = 2
      AND chapters.title = 'Nutrition in Plants'
)
DELETE FROM chapters
WHERE chapters.id IN (
    SELECT ranked.id FROM ranked WHERE ranked.row_number > 1
);

WITH ranked AS (
    SELECT topics.id,
           ROW_NUMBER() OVER (
               PARTITION BY topics.chapter_id, topics.title
               ORDER BY topics.id
           ) AS row_number
    FROM topics
    INNER JOIN chapters ON chapters.id = topics.chapter_id
    INNER JOIN subjects ON subjects.id = chapters.subject_id
    WHERE subjects.code = 'BIO'
      AND chapters.form_level = 2
      AND chapters.title = 'Nutrition in Plants'
      AND topics.title = 'Photosynthesis'
)
DELETE FROM notes
WHERE notes.topic_id IN (
    SELECT ranked.id FROM ranked WHERE ranked.row_number > 1
);

WITH ranked AS (
    SELECT topics.id,
           ROW_NUMBER() OVER (
               PARTITION BY topics.chapter_id, topics.title
               ORDER BY topics.id
           ) AS row_number
    FROM topics
    INNER JOIN chapters ON chapters.id = topics.chapter_id
    INNER JOIN subjects ON subjects.id = chapters.subject_id
    WHERE subjects.code = 'BIO'
      AND chapters.form_level = 2
      AND chapters.title = 'Nutrition in Plants'
      AND topics.title = 'Photosynthesis'
)
DELETE FROM assignments
WHERE assignments.topic_id IN (
    SELECT ranked.id FROM ranked WHERE ranked.row_number > 1
);

WITH ranked AS (
    SELECT topics.id,
           ROW_NUMBER() OVER (
               PARTITION BY topics.chapter_id, topics.title
               ORDER BY topics.id
           ) AS row_number
    FROM topics
    INNER JOIN chapters ON chapters.id = topics.chapter_id
    INNER JOIN subjects ON subjects.id = chapters.subject_id
    WHERE subjects.code = 'BIO'
      AND chapters.form_level = 2
      AND chapters.title = 'Nutrition in Plants'
      AND topics.title = 'Photosynthesis'
)
DELETE FROM exams
WHERE exams.topic_id IN (
    SELECT ranked.id FROM ranked WHERE ranked.row_number > 1
);

WITH ranked AS (
    SELECT topics.id,
           ROW_NUMBER() OVER (
               PARTITION BY topics.chapter_id, topics.title
               ORDER BY topics.id
           ) AS row_number
    FROM topics
    INNER JOIN chapters ON chapters.id = topics.chapter_id
    INNER JOIN subjects ON subjects.id = chapters.subject_id
    WHERE subjects.code = 'BIO'
      AND chapters.form_level = 2
      AND chapters.title = 'Nutrition in Plants'
      AND topics.title = 'Photosynthesis'
)
DELETE FROM activities
WHERE activities.topic_id IN (
    SELECT ranked.id FROM ranked WHERE ranked.row_number > 1
);

WITH ranked AS (
    SELECT topics.id,
           ROW_NUMBER() OVER (
               PARTITION BY topics.chapter_id, topics.title
               ORDER BY topics.id
           ) AS row_number
    FROM topics
    INNER JOIN chapters ON chapters.id = topics.chapter_id
    INNER JOIN subjects ON subjects.id = chapters.subject_id
    WHERE subjects.code = 'BIO'
      AND chapters.form_level = 2
      AND chapters.title = 'Nutrition in Plants'
      AND topics.title = 'Photosynthesis'
)
DELETE FROM topics
WHERE topics.id IN (
    SELECT ranked.id FROM ranked WHERE ranked.row_number > 1
);

WITH ranked AS (
    SELECT notes.id,
           ROW_NUMBER() OVER (
               PARTITION BY notes.student_id, notes.subject_id, notes.topic_id, notes.title
               ORDER BY notes.id
           ) AS row_number
    FROM notes
    INNER JOIN users student ON student.id = notes.student_id
    INNER JOIN subjects ON subjects.id = notes.subject_id
    WHERE student.school_login_id = '25-17442'
      AND subjects.code = 'BIO'
      AND notes.title = 'Photosynthesis Notes'
)
DELETE FROM notes
WHERE notes.id IN (
    SELECT ranked.id FROM ranked WHERE ranked.row_number > 1
);

WITH ranked AS (
    SELECT assignments.id,
           ROW_NUMBER() OVER (
               PARTITION BY assignments.teacher_id, assignments.subject_id, assignments.topic_id, assignments.title
               ORDER BY assignments.id
           ) AS row_number
    FROM assignments
    INNER JOIN users teacher ON teacher.id = assignments.teacher_id
    INNER JOIN subjects ON subjects.id = assignments.subject_id
    WHERE teacher.school_login_id = 'T-1001'
      AND subjects.code = 'BIO'
      AND assignments.title = 'Photosynthesis Practice'
)
DELETE FROM assignments
WHERE assignments.id IN (
    SELECT ranked.id FROM ranked WHERE ranked.row_number > 1
);

WITH ranked AS (
    SELECT assignment_questions.id,
           ROW_NUMBER() OVER (
               PARTITION BY assignment_questions.assignment_id, assignment_questions.sort_order
               ORDER BY assignment_questions.id
           ) AS row_number
    FROM assignment_questions
    INNER JOIN assignments ON assignments.id = assignment_questions.assignment_id
    INNER JOIN users teacher ON teacher.id = assignments.teacher_id
    WHERE teacher.school_login_id = 'T-1001'
      AND assignments.title = 'Photosynthesis Practice'
)
DELETE FROM assignment_questions
WHERE assignment_questions.id IN (
    SELECT ranked.id FROM ranked WHERE ranked.row_number > 1
);

WITH ranked AS (
    SELECT exams.id,
           ROW_NUMBER() OVER (
               PARTITION BY exams.teacher_id, exams.subject_id, exams.topic_id, exams.title
               ORDER BY exams.id
           ) AS row_number
    FROM exams
    INNER JOIN users teacher ON teacher.id = exams.teacher_id
    INNER JOIN subjects ON subjects.id = exams.subject_id
    WHERE teacher.school_login_id = 'T-1001'
      AND subjects.code = 'BIO'
      AND exams.title = 'Photosynthesis Checkpoint'
)
DELETE FROM exams
WHERE exams.id IN (
    SELECT ranked.id FROM ranked WHERE ranked.row_number > 1
);

WITH ranked AS (
    SELECT activities.id,
           ROW_NUMBER() OVER (
               PARTITION BY activities.teacher_id, activities.subject_id, activities.topic_id, activities.title
               ORDER BY activities.id
           ) AS row_number
    FROM activities
    INNER JOIN users teacher ON teacher.id = activities.teacher_id
    INNER JOIN subjects ON subjects.id = activities.subject_id
    WHERE teacher.school_login_id = 'T-1001'
      AND subjects.code = 'BIO'
      AND activities.title = 'Leaf Food Factory Project'
)
DELETE FROM activities
WHERE activities.id IN (
    SELECT ranked.id FROM ranked WHERE ranked.row_number > 1
);

INSERT INTO chapters (subject_id, form_level, title, term, sort_order)
SELECT subjects.id, 2, 'Nutrition in Plants', 'Term 1', 1
FROM subjects
WHERE subjects.code = 'BIO'
  AND NOT EXISTS (
      SELECT 1
      FROM chapters
      WHERE chapters.subject_id = subjects.id
        AND chapters.form_level = 2
        AND chapters.title = 'Nutrition in Plants'
  );

INSERT INTO topics (chapter_id, title, objectives, sort_order)
SELECT chapters.id, 'Photosynthesis', '["Describe photosynthesis", "Identify raw materials and products", "Relate leaf structure to photosynthesis"]'::jsonb, 1
FROM chapters
INNER JOIN subjects ON subjects.id = chapters.subject_id
WHERE subjects.code = 'BIO' AND chapters.title = 'Nutrition in Plants'
  AND NOT EXISTS (
      SELECT 1
      FROM topics
      WHERE topics.chapter_id = chapters.id
        AND topics.title = 'Photosynthesis'
  );

INSERT INTO notes (student_id, subject_id, chapter_id, topic_id, title, content, bookmarks, last_saved_at)
SELECT student.id, subjects.id, chapters.id, topics.id, 'Photosynthesis Notes',
       '{"html":"<h2>Photosynthesis</h2><p>Green plants make food using light energy, carbon dioxide, and water.</p>","plain_text":"Green plants make food using light energy, carbon dioxide, and water."}'::jsonb,
       '[{"label":"Definition","position":"intro"}]'::jsonb,
       NOW()
FROM users student
INNER JOIN subjects ON subjects.code = 'BIO'
INNER JOIN chapters ON chapters.subject_id = subjects.id AND chapters.title = 'Nutrition in Plants'
INNER JOIN topics ON topics.chapter_id = chapters.id AND topics.title = 'Photosynthesis'
WHERE student.school_login_id = '25-17442'
  AND NOT EXISTS (
      SELECT 1
      FROM notes
      WHERE notes.student_id = student.id
        AND notes.subject_id = subjects.id
        AND notes.topic_id = topics.id
        AND notes.title = 'Photosynthesis Notes'
  );

INSERT INTO assignments (teacher_id, subject_id, chapter_id, topic_id, title, instructions, available_from, due_at, status, grading_schema)
SELECT teacher.id, subjects.id, chapters.id, topics.id, 'Photosynthesis Practice',
       '{"text":"Answer all questions in complete sentences. You may add a drawing."}'::jsonb,
       NOW() - INTERVAL '1 day',
       NOW() + INTERVAL '7 days',
       'published',
       '{"total":20}'::jsonb
FROM users teacher
INNER JOIN subjects ON subjects.code = 'BIO'
INNER JOIN chapters ON chapters.subject_id = subjects.id AND chapters.title = 'Nutrition in Plants'
INNER JOIN topics ON topics.chapter_id = chapters.id AND topics.title = 'Photosynthesis'
WHERE teacher.school_login_id = 'T-1001'
  AND NOT EXISTS (
      SELECT 1
      FROM assignments
      WHERE assignments.teacher_id = teacher.id
        AND assignments.subject_id = subjects.id
        AND assignments.topic_id = topics.id
        AND assignments.title = 'Photosynthesis Practice'
  );

INSERT INTO assignment_questions (assignment_id, prompt, sort_order, max_score, settings)
SELECT assignments.id,
       '{"text":"Explain the process of photosynthesis."}'::jsonb,
       1,
       10,
       '{"answer_modes":["text","drawing","annotation"]}'::jsonb
FROM assignments
WHERE assignments.title = 'Photosynthesis Practice'
  AND NOT EXISTS (
      SELECT 1
      FROM assignment_questions
      WHERE assignment_questions.assignment_id = assignments.id
        AND assignment_questions.sort_order = 1
  );

INSERT INTO exams (teacher_id, subject_id, chapter_id, topic_id, title, instructions, starts_at, ends_at, duration_minutes, status, rules)
SELECT teacher.id, subjects.id, chapters.id, topics.id, 'Photosynthesis Checkpoint',
       '{"text":"Complete all questions before the timer ends."}'::jsonb,
       NOW() - INTERVAL '1 hour',
       NOW() + INTERVAL '1 day',
       30,
       'published',
       '{"autosubmit":true}'::jsonb
FROM users teacher
INNER JOIN subjects ON subjects.code = 'BIO'
INNER JOIN chapters ON chapters.subject_id = subjects.id AND chapters.title = 'Nutrition in Plants'
INNER JOIN topics ON topics.chapter_id = chapters.id AND topics.title = 'Photosynthesis'
WHERE teacher.school_login_id = 'T-1001'
  AND NOT EXISTS (
      SELECT 1
      FROM exams
      WHERE exams.teacher_id = teacher.id
        AND exams.subject_id = subjects.id
        AND exams.topic_id = topics.id
        AND exams.title = 'Photosynthesis Checkpoint'
  );

INSERT INTO activities (teacher_id, subject_id, chapter_id, topic_id, title, brief, due_at, status, rubric)
SELECT teacher.id, subjects.id, chapters.id, topics.id, 'Leaf Food Factory Project',
       '{"text":"Create a poster showing how leaves make food."}'::jsonb,
       NOW() + INTERVAL '14 days',
       'published',
       '{"science":10,"creativity":5,"communication":5}'::jsonb
FROM users teacher
INNER JOIN subjects ON subjects.code = 'BIO'
INNER JOIN chapters ON chapters.subject_id = subjects.id AND chapters.title = 'Nutrition in Plants'
INNER JOIN topics ON topics.chapter_id = chapters.id AND topics.title = 'Photosynthesis'
WHERE teacher.school_login_id = 'T-1001'
  AND NOT EXISTS (
      SELECT 1
      FROM activities
      WHERE activities.teacher_id = teacher.id
        AND activities.subject_id = subjects.id
        AND activities.topic_id = topics.id
        AND activities.title = 'Leaf Food Factory Project'
  );

COMMIT;
