BEGIN;

WITH demo_students AS (
    SELECT users.id,
           users.school_login_id
    FROM users
    WHERE users.school_login_id IN ('25-17442', '25-17443')
),
demo_groups AS (
    SELECT learning_groups.id,
           learning_groups.display_name
    FROM learning_groups
    WHERE learning_groups.display_name IN ('Senior Two East', 'Senior Two West')
)
UPDATE student_learning_groups
SET status = 'inactive'
FROM demo_students, demo_groups
WHERE student_learning_groups.student_id = demo_students.id
  AND student_learning_groups.learning_group_id = demo_groups.id
  AND (
      (demo_students.school_login_id = '25-17442' AND demo_groups.display_name = 'Senior Two West')
      OR (demo_students.school_login_id = '25-17443' AND demo_groups.display_name = 'Senior Two East')
  );

INSERT INTO student_learning_groups (student_id, learning_group_id, status)
SELECT users.id,
       learning_groups.id,
       'active'
FROM users
INNER JOIN learning_groups
   ON (
       (users.school_login_id = '25-17442' AND learning_groups.display_name = 'Senior Two East')
       OR (users.school_login_id = '25-17443' AND learning_groups.display_name = 'Senior Two West')
   )
WHERE users.school_login_id IN ('25-17442', '25-17443')
ON CONFLICT (student_id, learning_group_id) DO UPDATE SET
    status = 'active';

COMMIT;
