<?php
$submittedAttemptCount = count($attempts ?? []);
$state = $submittedAttemptCount > 0 ? 'submitted' : exam_state($exam);
?>

<section class="workspace-hero teacher-hero">
    <div>
        <span class="eyebrow"><?= e((string) ($exam['class_name'] ?? 'Class stream')) ?> · <?= e($exam['subject_name']) ?></span>
        <h2><?= e($exam['title']) ?> Attempts</h2>
        <p>Review submitted learner attempts for this timed exam. Submission locking remains preserved.</p>
    </div>
    <div class="hero-actions">
        <?= $submittedAttemptCount > 0 ? status_badge('submitted', $submittedAttemptCount . ' submitted') : status_badge($state) ?>
        <a class="secondary-link" href="/teacher/exams/<?= e((string) $exam['id']) ?>/edit">Edit Exam</a>
        <a class="secondary-link" href="/teacher/exams">Exams</a>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success"><?= e((string) $flash) ?></div>
<?php endif; ?>

<section class="summary-grid compact-summary">
    <div class="summary-card metric-card accent-blue">
        <span class="metric-icon"><?= ui_icon('users') ?></span>
        <span>Submitted</span>
        <strong><?= e((string) count($attempts ?? [])) ?></strong>
        <small>Learner attempts</small>
    </div>
    <div class="summary-card metric-card accent-amber">
        <span class="metric-icon"><?= ui_icon('exams') ?></span>
        <span>Duration</span>
        <strong><?= e((string) $exam['duration_minutes']) ?></strong>
        <small>Minutes</small>
    </div>
    <div class="summary-card metric-card accent-green">
        <span class="metric-icon"><?= ui_icon('mark') ?></span>
        <span>Starts</span>
        <strong><?= e(short_datetime($exam['starts_at'] ?? null)) ?></strong>
        <small>Opening time</small>
    </div>
    <div class="summary-card metric-card accent-red">
        <span class="metric-icon"><?= ui_icon('archive') ?></span>
        <span>Closes</span>
        <strong><?= e(short_datetime($exam['ends_at'] ?? null)) ?></strong>
        <small>Auto-submit time</small>
    </div>
</section>

<section class="panel">
    <div class="panel-header">
        <h2>Submitted Attempts</h2>
    </div>
    <div class="list-stack">
        <?php foreach (($attempts ?? []) as $attempt): ?>
            <div class="list-row management-row">
                <a class="row-main" href="/teacher/exams/<?= e((string) $exam['id']) ?>/attempts/<?= e((string) $attempt['student_id']) ?>/mark">
                    <span>
                        <?= e($attempt['student_name']) ?>
                        <?= ((int) ($attempt['marked_count'] ?? 0) >= (int) ($attempt['answered_count'] ?? 0) && (int) ($attempt['answered_count'] ?? 0) > 0) ? status_badge('marked') : status_badge('submitted') ?>
                        <small><?= e($attempt['school_login_id']) ?></small>
                    </span>
                    <small>
                        <?= e((string) ($attempt['answered_count'] ?? 0)) ?> answers ·
                        <?= e((string) ($attempt['marked_count'] ?? 0)) ?> marked ·
                        submitted <?= e(short_datetime($attempt['submitted_at'] ?? null)) ?>
                    </small>
                </a>
                <div class="row-actions">
                    <a class="primary-link compact-link" href="/teacher/exams/<?= e((string) $exam['id']) ?>/attempts/<?= e((string) $attempt['student_id']) ?>/mark">Mark attempt</a>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (empty($attempts)): ?>
            <div class="empty-state">No learner has submitted this exam yet.</div>
        <?php endif; ?>
    </div>
</section>
