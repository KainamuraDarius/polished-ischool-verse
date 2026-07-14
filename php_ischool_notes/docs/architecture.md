# Module B Architecture

## Scope

Build only **iSchool Notes**, the Digital Learning Workspace.

Included:

- Interactive notes
- Assignments
- Activities of integration
- Digital exams
- Annotation engine
- Teacher marking
- Feedback and grades
- Attachments
- Reading progress
- Student and teacher role dashboards

Excluded:

- Timetable
- Calendar
- Reports
- Monitor
- Whiteboard
- iSchoolBook

## Application Style

The module will use a custom PHP MVC structure:

```text
HTTP Request
 -> Router
 -> Middleware
 -> Controller
 -> Service
 -> Repository
 -> PostgreSQL through PDO
 -> View or JSON response
```

## Main Layers

### Public Layer

Files exposed to Apache:

- `public/index.php`
- `public/assets/`
- upload access only through controlled routes

All requests should pass through `public/index.php`.

### Routing Layer

Routes are grouped by:

- Auth routes
- Student dashboard routes
- Teacher dashboard routes
- Notes routes
- Assignment routes
- Activity routes
- Exam routes
- Annotation routes
- API routes

### Middleware Layer

Middleware handles:

- Session authentication
- Role checks
- CSRF validation
- Request method protection
- Input size protection

### Controller Layer

Controllers should stay thin. They should:

- Validate request intent
- Call services
- Return views or JSON

### Service Layer

Services hold business rules:

- Autosave note
- Submit assignment
- Lock submitted work
- Start exam attempt
- Auto-submit expired exam
- Append annotation layer
- Add teacher feedback
- Release grade

### Repository Layer

Repositories handle database access using PDO prepared statements.

No SQL should be written directly inside views.

### View Layer

Use PHP templates with shared layouts:

- login view
- teacher dashboard
- student dashboard
- note editor
- assignment workspace
- exam workspace
- marking workspace

Use Bootstrap 5 for layout and jQuery/ES6 for browser interactions.

## Authentication Flow

The school gives each user credentials.

Examples:

```text
Student login ID: 25-17442 (Senior Two East)
Teacher login ID: T-1001
```

Login flow:

```text
User submits login ID and password
 -> system checks users table
 -> password_verify()
 -> session regenerated
 -> role checked
 -> student goes to /student/dashboard
 -> teacher goes to /teacher/dashboard
```

Use one user table, not separate login systems.

## Roles

Minimum roles:

- `student`
- `teacher`
- `admin`

Permissions:

```text
student:
  create/edit own notes
  answer assignments
  take exams
  submit activities
  view own feedback and grades

teacher:
  create assignments
  create exams
  create activities
  view assigned student submissions
  annotate and mark work
  give feedback and grades

admin:
  manage users, subjects, chapters, topics, and school-level setup
```

## Annotation Design

Annotations must be append-only.

Layers:

```text
original
student
teacher
teacher_comment
```

Annotation records store:

- target type
- target ID
- author ID
- layer
- tool
- JSONB stroke data
- style JSONB
- sequence number

Student work is never overwritten by teacher marking.

## Autosave Design

Autosave uses debounced AJAX requests.

Targets:

- notes
- student assignment answers
- exam answers
- activity submissions
- annotations

Browser state:

```text
Saving...
Saved
Could not save
```

Server rules:

- accept only authenticated requests
- validate CSRF token
- use transactions where multiple rows update
- reject edits after submission lock

## File Upload Design

Attachments should support:

- images
- PDFs
- videos
- audio
- documents

Storage:

- file stored on disk under non-public or controlled directory
- metadata stored in `attachments`

Security:

- validate extension
- validate MIME type
- limit file size
- generate safe server filename
- never trust original filename

## API Response Style

Use JSON for browser actions:

```json
{
  "ok": true,
  "message": "Saved",
  "data": {}
}
```

Errors:

```json
{
  "ok": false,
  "message": "This submission is locked.",
  "errors": {}
}
```
