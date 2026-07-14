# Folder Structure

Recommended custom PHP MVC structure:

```text
php_ischool_notes/
  app/
    Controllers/
      AuthController.php
      Student/
        DashboardController.php
        NoteController.php
        AssignmentController.php
        ExamController.php
        ActivityController.php
      Teacher/
        DashboardController.php
        AssignmentController.php
        ExamController.php
        ActivityController.php
        MarkingController.php
      Api/
        AutosaveController.php
        AnnotationController.php
        UploadController.php
    Core/
      App.php
      Router.php
      Request.php
      Response.php
      Controller.php
      View.php
      Database.php
      Session.php
      Csrf.php
      Validator.php
    Middleware/
      AuthMiddleware.php
      RoleMiddleware.php
      CsrfMiddleware.php
    Models/
      User.php
      Role.php
      Subject.php
      Chapter.php
      Topic.php
      Note.php
      Assignment.php
      Exam.php
      Annotation.php
      Grade.php
    Repositories/
      UserRepository.php
      NoteRepository.php
      AssignmentRepository.php
      ExamRepository.php
      AnnotationRepository.php
      FeedbackRepository.php
    Services/
      AuthService.php
      NoteService.php
      AssignmentService.php
      ExamService.php
      AnnotationService.php
      MarkingService.php
      UploadService.php
    Support/
      helpers.php
  bootstrap/
    app.php
  config/
    app.php
    database.php
    security.php
    uploads.php
  database/
    migrations/
      001_create_users_and_roles.sql
      002_create_academic_structure.sql
      003_create_notes.sql
      004_create_assignments.sql
      005_create_activities.sql
      006_create_exams.sql
      007_create_annotations_marking.sql
      008_create_attachments_progress.sql
    seeds/
      demo_secondary_school.sql
  public/
    index.php
    assets/
      css/
        app.css
      js/
        app.js
        autosave.js
        annotation-canvas.js
        exam-timer.js
      vendor/
  resources/
    views/
      layouts/
        app.php
        auth.php
      auth/
        login.php
      student/
        dashboard.php
        notes/
          index.php
          editor.php
        assignments/
          show.php
        exams/
          attempt.php
        activities/
          show.php
      teacher/
        dashboard.php
        assignments/
          index.php
          create.php
          show.php
        exams/
          index.php
          create.php
          show.php
        activities/
          index.php
          create.php
        marking/
          queue.php
          mark.php
  routes/
    web.php
    api.php
  storage/
    uploads/
    logs/
    cache/
  tests/
  vendor/
  .env.example
  composer.json
```

## Key Rule

Only `public/` should be web-accessible through Apache.

Apache document root should point to:

```text
php_ischool_notes/public
```

## Why This Structure

- Keeps Module B isolated
- Easy to integrate into bigger iSchoolVerse later
- Separates controllers, services, repositories, and views
- Avoids mixing SQL with templates
- Keeps uploads away from public access unless explicitly served
