# Step-by-Step Development Plan

Build phase by phase. Do not build the whole module at once.

## Phase 1: Architecture and Planning

Status: current phase.

Deliverables:

- Module B architecture
- folder structure
- PostgreSQL schema
- development plan

## Phase 2: PHP MVC Foundation

Build:

- Composer setup
- PSR-4 autoloading
- `public/index.php`
- router
- request and response classes
- base controller
- view renderer
- environment config loader
- PDO database connection
- error handling

Exit criteria:

- `/` route renders
- `/health` route returns JSON
- database connection test works

## Phase 3: Authentication and Roles

Build:

- users and roles migrations
- login page
- logout
- password verification
- session regeneration after login
- CSRF tokens
- role middleware
- redirect by role

Routes:

```text
GET  /login
POST /login
POST /logout
GET  /student/dashboard
GET  /teacher/dashboard
```

Exit criteria:

- student login redirects to student dashboard
- teacher login redirects to teacher dashboard
- protected routes reject guests

## Phase 4: Academic Structure

Build:

- subjects
- chapters
- topics
- admin/teacher setup screens where needed

Secondary school labels:

```text
Senior One
Senior Two
Senior Three
Senior Four
Senior Five
Senior Six
```

Exit criteria:

- teacher can see assigned subjects
- student can see enrolled subjects

## Phase 5: Interactive Notes

Build:

- notes list
- note editor
- autosave endpoint
- version history
- bookmarks
- reading progress

Routes:

```text
GET  /student/notes
GET  /student/notes/create
GET  /student/notes/{id}
POST /student/notes
POST /student/notes/{id}
POST /student/notes/{id}/autosave
GET  /student/subjects
GET  /student/subjects/{id}
```

Exit criteria:

- student creates note
- note autosaves without reload
- note version snapshot can be viewed

Current status: working vertical slice implemented.

Included:

- student subject catalogue using active secondary-school subjects
- teacher class/subject workspace using active Module B subjects
- teacher-created learner notes
- subject detail page with chapters, topics, and related learner notes
- notes list
- create/edit note workspace
- organization by subject, chapter, and topic
- typed learner notes
- resource links for simulations, videos, images, GIFs, or research
- secure inline note attachments
- bookmarks stored as JSON
- reading progress tracking
- version history through `note_versions`
- autosave endpoint for existing notes

## Phase 6: Assignments

Build teacher side:

- create assignment
- add questions
- publish assignment

Build student side:

- view assignment
- answer questions
- autosave answers
- submit and lock answers

Exit criteria:

- submitted answer cannot be edited
- teacher can see submitted answer

Current status: working vertical slice implemented.

Included:

- teacher assignment list and creation form
- student assignment list and attempt workspace
- typed answers
- canvas annotation JSON saving
- secure inline attachment upload and viewing
- submit-and-lock behavior
- teacher marking workspace
- teacher annotation layer stored separately from learner work
- released score and feedback visible to the learner

## Phase 7: Activities of Integration

Build:

- teacher creates activity
- student submits essay/media/project
- group submission support
- lock on submission

Exit criteria:

- activity submission supports JSON content and attachments

## Phase 8: Digital Exams

Build:

- exam creation
- exam questions
- start exam
- timer
- autosave answers
- fullscreen request
- auto-submit on expiry
- resume after interruption
- lock after submission

Exit criteria:

- exam cannot be edited after submission
- expired exam auto-submits

Current status: working vertical slice implemented.

Included:

- teacher exam list and creation form
- one or two exam questions per exam
- student exam list and timed workspace
- red learner count for open or scheduled exams needing action
- configured start time blocks early access
- configured stop time auto-locks expired started attempts
- fullscreen prompt
- typed answers and annotation canvas
- autosave endpoint
- server-side remaining-time calculation
- resume after interruption using saved answer rows
- manual submit and lock
- client-side auto-submit when timer reaches zero
- server-side auto-submit if an expired exam is opened again

## Phase 9: Annotation Engine

Build:

- canvas overlay
- pen
- pencil
- highlighter
- eraser
- shapes
- text
- undo
- redo
- zoom
- pan
- JSONB stroke saving

Exit criteria:

- student annotation saves to layer `student`
- teacher annotation saves to layer `teacher`
- teacher comments save to layer `teacher_comment`
- existing student annotations are never overwritten

## Phase 10: Teacher Marking

Build:

- marking queue
- open learner work
- tick/cross/circle/highlight tools
- comments
- score and rubric
- feedback release

Exit criteria:

- teacher marks work without modifying student layer
- student sees released grade and feedback

## Phase 11: Attachments and Upload Security

Build:

- upload endpoint
- file validation
- metadata storage
- controlled download/view route

Exit criteria:

- invalid files rejected
- uploads are linked to notes, answers, exams, or activities

## Phase 12: Hardening

Build:

- input validation
- audit logging
- pagination
- rate limits for autosave
- secure headers
- session cookie hardening
- Apache production config

Exit criteria:

- module is ready to integrate into larger iSchoolVerse system

## Immediate Next Action

Next implementation phase should be:

```text
Phase 2: PHP MVC Foundation
```
