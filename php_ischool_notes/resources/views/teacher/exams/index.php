<?php
$submittedTotal = 0;
$activeTotal = 0;
$upcomingTotal = 0;
$closedTotal = 0;

foreach (($exams ?? []) as $exam) {
    $submitted = (int) ($exam['submitted_count'] ?? 0);
    $submittedTotal += $submitted;
    $state = $submitted > 0 ? 'submitted' : exam_state($exam);
    if ($state === 'active') {
        $activeTotal++;
    } elseif ($state === 'scheduled') {
        $upcomingTotal++;
    } elseif ($state === 'closed') {
        $closedTotal++;
    }
}
?>

<section class="workspace-hero teacher-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow">Teacher workspace</span>
        <h2>Digital Exams</h2>
        <p>Create timed assessments with autosave, locking, and secure submission.</p>
        <div class="hero-stat-line">
            <span><strong><?= e((string) $activeTotal) ?></strong> active</span>
            <span><strong><?= e((string) $upcomingTotal) ?></strong> upcoming</span>
            <span><strong><?= e((string) $submittedTotal) ?></strong> submitted</span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong><?= e((string) count($exams ?? [])) ?></strong><small>Exams</small></span>
        <a class="primary-link icon-button" href="/teacher/exams/create"><?= ui_icon('plus') ?><span>Create Exam</span></a>
        <a class="secondary-link icon-button" href="/teacher/classes"><?= ui_icon('classes') ?><span>Review Classes</span></a>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success action-notice">
        <span class="notice-icon"><?= ui_icon('mark') ?></span>
        <span>
            <strong>Success</strong>
            <small><?= e((string) $flash) ?></small>
        </span>
    </div>
<?php endif; ?>

<section class="summary-grid compact-summary exam-summary-grid">
    <div class="summary-card metric-card accent-blue">
        <span class="metric-icon"><?= ui_icon('exams') ?></span>
        <span>Total</span>
        <strong><?= e((string) count($exams ?? [])) ?></strong>
        <small>Created exams</small>
    </div>
    <div class="summary-card metric-card accent-green">
        <span class="metric-icon"><?= ui_icon('mark') ?></span>
        <span>Active</span>
        <strong><?= e((string) $activeTotal) ?></strong>
        <small>Open right now</small>
    </div>
    <div class="summary-card metric-card accent-amber">
        <span class="metric-icon"><?= ui_icon('exams') ?></span>
        <span>Upcoming</span>
        <strong><?= e((string) $upcomingTotal) ?></strong>
        <small>Scheduled to open</small>
    </div>
    <div class="summary-card metric-card accent-red">
        <span class="metric-icon"><?= ui_icon('users') ?></span>
        <span>Submitted</span>
        <strong><?= e((string) $submittedTotal) ?></strong>
        <small><?= e((string) $closedTotal) ?> closed exams</small>
    </div>
</section>

<section class="panel teacher-management-panel">
    <div class="panel-header">
        <h2>Created Exams</h2>
        <a href="/teacher/classes">Review by workspace</a>
    </div>
    <div class="list-stack">
        <?php foreach (($exams ?? []) as $exam): ?>
            <?php
            $submitted = (int) ($exam['submitted_count'] ?? 0);
            $state = $submitted > 0 ? 'submitted' : exam_state($exam);
            $stateRowClass = in_array($state, ['active', 'scheduled', 'closed'], true) ? 'exam-row-' . $state : '';
            $learners = (int) ($exam['learner_count'] ?? 0);
            $completion = $learners > 0 ? min(100, (int) round(($submitted / $learners) * 100)) : 0;
            ?>
            <div class="list-row assignment-row management-row exam-management-row <?= e($stateRowClass) ?>">
                <a class="row-main" href="/teacher/exams/<?= e((string) $exam['id']) ?>/edit">
                    <span>
                        <?= e($exam['title']) ?>
                        <?= $submitted > 0 ? status_badge('submitted', $submitted . ' submitted') : status_badge($state) ?>
                    </span>
                    <small>
                        <?= e((string) ($exam['class_name'] ?? 'Class stream')) ?> ·
                        <?= e($exam['subject_name']) ?> ·
                        <?= e((string) $exam['duration_minutes']) ?> min
                    </small>
                    <span class="row-meta">
                        <small>Starts <?= e(short_datetime($exam['starts_at'] ?? null)) ?></small>
                        <small>Closes <?= e(short_datetime($exam['ends_at'] ?? null)) ?></small>
                        <small><?= e((string) $submitted) ?> submitted</small>
                        <small><?= e((string) $completion) ?>% complete</small>
                    </span>
                    <span class="submission-progress" aria-hidden="true"><span style="width: <?= e((string) $completion) ?>%"></span></span>
                </a>
                <div class="row-actions">
                    <?php if ($submitted > 0): ?>
                        <a class="primary-link compact-link" href="/teacher/exams/<?= e((string) $exam['id']) ?>/attempts">View Attempts</a>
                    <?php else: ?>
                        <a class="secondary-link compact-link" href="/teacher/exams/<?= e((string) $exam['id']) ?>/attempts">View Attempts</a>
                    <?php endif; ?>
                    <a class="secondary-link compact-link" href="/teacher/exams/<?= e((string) $exam['id']) ?>/edit"><?= ui_icon('edit') ?><span>Edit</span></a>
                    <?php if (($exam['status'] ?? '') !== 'archived'): ?>
                        <form class="inline-form" method="post" action="/teacher/exams/<?= e((string) $exam['id']) ?>/archive">
                            <?= csrf_field() ?>
                            <button class="archive-button compact-button" type="submit" data-confirm-submit="Archive this exam and hide it from learners?"><?= ui_icon('archive') ?><span>Archive</span></button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (empty($exams)): ?>
            <a class="empty-state" href="/teacher/exams/create">No exams created yet. Create your first timed exam.</a>
        <?php endif; ?>
    </div>
</section>
