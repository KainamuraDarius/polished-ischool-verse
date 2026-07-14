# iSchool Notes

This folder is the clean PHP 8.3+ direction for **Module B only** of iSchoolVerse.

Module B is:

```text
iSchool Notes - Digital Learning Workspace
```

It does not include timetable, calendar, reports, monitor, whiteboard, or iSchoolBook.

## Technology Direction

- PHP 8.3+
- Object-oriented PHP
- MVC architecture
- Composer autoloading
- PDO with prepared statements
- PostgreSQL
- REST-style APIs
- Apache
- HTML5, CSS3, Bootstrap 5
- JavaScript ES6 and jQuery

## Current Output

The project now contains the planning docs plus the first real PHP MVC foundation:

1. [Architecture](docs/architecture.md)
2. [Folder Structure](docs/folder_structure.md)
3. [Database Schema](docs/database_schema.md)
4. [Development Plan](docs/development_plan.md)

## Run Locally

Install the PHP PostgreSQL driver on Debian:

```bash
sudo dpkg --configure -a
sudo apt update
sudo apt install php-pgsql
```

Check that PHP now has the PostgreSQL PDO driver:

```bash
php -m | grep pdo_pgsql
```

Create a PostgreSQL database:

```bash
sudo -u postgres createdb ischool_notes_php
```

Copy environment config:

```bash
cd php_ischool_notes
cp .env.example .env
```

Run migrations and seed data:

```bash
php bin/migrate.php
php bin/seed.php
```

Start the PHP development server:

```bash
php -S 127.0.0.1:8080 -t public
```

For larger note media uploads, start the development server with matching PHP request limits:

```bash
php -d upload_max_filesize=64M -d post_max_size=256M -d max_file_uploads=100 -S 127.0.0.1:8080 -t public
```

Open:

```text
http://127.0.0.1:8080
```

Demo logins:

```text
Teacher: T-1001 / TeacherDemo123
Student: 25-17442 / StudentDemo123 (Senior Two East)
Student: 25-17443 / StudentDemo123 (Senior Two West)
```

Current working Module B workflow:

- Student dashboard shows red counts for assignments and exams still needing action
- Student opens subjects at `/student/subjects`
- Student creates and edits notes at `/student/notes`
- Notes are organized by subject, chapter, and topic with bookmarks, resources, attachments, reading progress, autosave, and version history
- Teacher opens class/subject workspaces at `/teacher/classes`
- Teacher creates guided learner notes at `/teacher/notes/create`
- Teacher creates and publishes assignments at `/teacher/assignments`
- Student opens assignments at `/student/assignments`
- Student types, annotates on-screen, uploads inline media/files, saves, then submits
- Submission locks learner work after submit
- Teacher marks submitted work directly in the browser at `/teacher/answers/{id}/mark`
- Teacher marking is stored as a separate annotation layer and released with score/feedback
- Attachments are viewed inline through protected app routes, so neither side needs to download files
- Teacher creates timed digital exams at `/teacher/exams`
- Student takes exams at `/student/exams`
- Scheduled exams stay locked until their configured start time
- Exam answers autosave, resume after interruption, lock after submission, and auto-submit when time ends
- Started exams are submitted and locked when their configured stop time has passed
- Exam workspace includes timer, fullscreen prompt, typed answers, and annotation tools

## Apache

Set Apache document root to:

```text
php_ischool_notes/public
```

Only the `public/` directory should be web-accessible.
