<?php
$submittedTotal = 0;
$publishedTotal = 0;
$draftTotal = 0;

foreach (($assignments ?? []) as $assignment) {
    $submittedTotal += (int) ($assignment['submitted_count'] ?? 0);
    if (($assignment['status'] ?? '') === 'published') {
        $publishedTotal++;
    } elseif (($assignment['status'] ?? '') === 'draft') {
        $draftTotal++;
    }
}
?>

<section class="workspace-hero teacher-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow">Teacher workspace</span>
        <h2>Assignments</h2>
        <p>Create, publish, and mark learner work without downloads.</p>
        <div class="hero-stat-line">
            <span><strong><?= e((string) count($assignments ?? [])) ?></strong> created</span>
            <span><strong><?= e((string) $submittedTotal) ?></strong> submissions</span>
            <span><strong><?= e((string) $draftTotal) ?></strong> drafts</span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong><?= e((string) $submittedTotal) ?></strong><small>Marked next</small></span>
        <a class="primary-link icon-button" href="/teacher/assignments/create"><?= ui_icon('plus') ?><span>Create Assignment</span></a>
        <a class="secondary-link icon-button" href="/teacher/classes"><?= ui_icon('classes') ?><span>Choose Workspace</span></a>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success"><?= e((string) $flash) ?></div>
<?php endif; ?>

<section class="summary-grid compact-summary">
    <div class="summary-card metric-card accent-blue">
        <span class="metric-icon"><?= ui_icon('assignments') ?></span>
        <span>Total</span>
        <strong><?= e((string) count($assignments ?? [])) ?></strong>
        <small>Assignments created</small>
    </div>
    <div class="summary-card metric-card accent-green">
        <span class="metric-icon"><?= ui_icon('mark') ?></span>
        <span>Submissions</span>
        <strong><?= e((string) $submittedTotal) ?></strong>
        <small>Ready for review</small>
    </div>
    <div class="summary-card metric-card accent-amber">
        <span class="metric-icon"><?= ui_icon('classes') ?></span>
        <span>Published</span>
        <strong><?= e((string) $publishedTotal) ?></strong>
        <small>Visible to learners</small>
    </div>
    <div class="summary-card metric-card accent-red">
        <span class="metric-icon"><?= ui_icon('edit') ?></span>
        <span>Drafts</span>
        <strong><?= e((string) $draftTotal) ?></strong>
        <small>Need finishing</small>
    </div>
</section>

<section class="panel teacher-management-panel">
    <div class="panel-header">
        <h2>Created Assignments</h2>
        <a href="/teacher/classes">Choose workspace</a>
    </div>
    <div class="list-stack">
        <?php foreach (($assignments ?? []) as $assignment): ?>
            <?php
            $submitted = (int) ($assignment['submitted_count'] ?? 0);
            $learners = (int) ($assignment['learner_count'] ?? 0);
            $pending = max(0, $learners - $submitted);
            $hasWaiting = $submitted > 0;
            $completion = $learners > 0 ? min(100, (int) round(($submitted / $learners) * 100)) : 0;
            ?>
            <div class="list-row assignment-row management-row <?= $hasWaiting ? 'needs-action-row' : '' ?>">
                <a class="row-main" href="/teacher/assignments/<?= e((string) $assignment['id']) ?>/submissions">
                    <span>
                        <?= e($assignment['title']) ?>
                        <?= status_badge((string) $assignment['status']) ?>
                    </span>
                    <small>
                        <?= e((string) ($assignment['class_name'] ?? 'Class stream')) ?> ·
                        <?= e($assignment['subject_name']) ?> ·
                        opens <?= e(short_datetime($assignment['available_from'] ?? null)) ?> ·
                        due <?= e(short_datetime($assignment['due_at'] ?? null)) ?> ·
                        created <?= e(short_datetime($assignment['created_at'] ?? null)) ?>
                    </small>
                    <span class="row-meta">
                        <small><?= e((string) $submitted) ?> submitted</small>
                        <small><?= e((string) $pending) ?> pending</small>
                        <small><?= e((string) $completion) ?>% complete</small>
                    </span>
                    <span class="submission-progress" aria-hidden="true"><span style="width: <?= e((string) $completion) ?>%"></span></span>
                </a>
                <div class="row-actions">
                    <?php if ($hasWaiting): ?>
                        <a class="primary-link compact-link" href="/teacher/assignments/<?= e((string) $assignment['id']) ?>/submissions">Mark now</a>
                    <?php else: ?>
                        <a class="secondary-link compact-link" href="/teacher/assignments/<?= e((string) $assignment['id']) ?>/submissions">View submissions</a>
                    <?php endif; ?>
                    <a class="secondary-link compact-link" href="/teacher/assignments/<?= e((string) $assignment['id']) ?>/edit"><?= ui_icon('edit') ?><span>Edit</span></a>
                    <?php if (($assignment['status'] ?? '') !== 'archived'): ?>
                        <form class="inline-form" method="post" action="/teacher/assignments/<?= e((string) $assignment['id']) ?>/archive">
                            <?= csrf_field() ?>
                            <button class="archive-button compact-button" type="submit" data-confirm-submit="Archive this assignment and hide it from learners?"><?= ui_icon('archive') ?><span>Archive</span></button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (empty($assignments)): ?>
            <a class="empty-state" href="/teacher/assignments/create">No assignments created yet. Create your first assignment.</a>
        <?php endif; ?>
    </div>
</section>
