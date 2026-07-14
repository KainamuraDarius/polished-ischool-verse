<?php
$pending = count(array_filter(($exams ?? []), static fn (array $exam): bool => in_array(($exam['availability_status'] ?? ''), ['open', 'scheduled'], true)));
$submitted = count(array_filter(($exams ?? []), static fn (array $exam): bool => ($exam['availability_status'] ?? '') === 'submitted'));
$missed = count(array_filter(($exams ?? []), static fn (array $exam): bool => ($exam['availability_status'] ?? '') === 'missed'));
?>

<section class="workspace-hero learner-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow">Learner workspace</span>
        <h2>Digital Exams</h2>
        <p>Start exams only when open, keep autosave visible, and submit before the timer ends.</p>
        <div class="hero-stat-line">
            <span><strong><?= e((string) $pending) ?></strong> open/scheduled</span>
            <span><strong><?= e((string) $submitted) ?></strong> submitted</span>
            <span><strong><?= e((string) $missed) ?></strong> missed</span>
            <span><strong><?= e((string) count($exams ?? [])) ?></strong> total</span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong><?= e((string) $pending) ?></strong><small>Ready</small></span>
        <a class="secondary-link icon-button" href="/student/notes"><?= ui_icon('notes') ?><span>Revise Notes</span></a>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success"><?= e((string) $flash) ?></div>
<?php endif; ?>

<section class="summary-grid compact-summary">
    <div class="summary-card metric-card accent-red">
        <span class="metric-icon"><?= ui_icon('exams') ?></span>
        <span>Open/Scheduled</span>
        <strong><?= e((string) $pending) ?></strong>
        <small>Needs attention</small>
    </div>
    <div class="summary-card metric-card accent-green">
        <span class="metric-icon"><?= ui_icon('mark') ?></span>
        <span>Submitted</span>
        <strong><?= e((string) $submitted) ?></strong>
        <small>Locked attempts</small>
    </div>
    <div class="summary-card metric-card accent-red">
        <span class="metric-icon"><?= ui_icon('archive') ?></span>
        <span>Missed</span>
        <strong><?= e((string) $missed) ?></strong>
        <small>Not opened in time</small>
    </div>
    <div class="summary-card metric-card accent-blue">
        <span class="metric-icon"><?= ui_icon('classes') ?></span>
        <span>Total</span>
        <strong><?= e((string) count($exams ?? [])) ?></strong>
        <small>Published exams</small>
    </div>
</section>

<section class="panel">
    <div class="panel-header">
        <h2>Available Exams</h2>
    </div>
    <div class="list-stack">
        <?php foreach (($exams ?? []) as $exam): ?>
            <a class="list-row assignment-row learner-list-row learner-task-row exam-learner-row status-<?= e((string) ($exam['availability_status'] ?? 'draft')) ?>" href="/student/exams/<?= e((string) $exam['id']) ?>">
                <span class="metric-icon"><?= ui_icon('exams') ?></span>
                <span>
                    <?= e($exam['title']) ?>
                    <?php if (($exam['availability_status'] ?? '') === 'open'): ?>
                        <?= status_badge('active', 'Started') ?>
                    <?php elseif (($exam['availability_status'] ?? '') === 'scheduled'): ?>
                        <?= status_badge('scheduled') ?>
                    <?php elseif (($exam['availability_status'] ?? '') === 'missed'): ?>
                        <?= status_badge('missed') ?>
                    <?php elseif (($exam['availability_status'] ?? '') === 'closed'): ?>
                        <?= status_badge('closed') ?>
                    <?php else: ?>
                        <?= status_badge('submitted') ?>
                    <?php endif; ?>
                </span>
                <small>
                    <?= e($exam['subject_name']) ?> · <?= e((string) $exam['duration_minutes']) ?> min
                    <?php if (! empty($exam['starts_at'])): ?>
                        · opens <?= e(short_datetime($exam['starts_at'])) ?>
                    <?php endif; ?>
                    <?php if (! empty($exam['ends_at'])): ?>
                        · closes <?= e(short_datetime($exam['ends_at'])) ?>
                    <?php endif; ?>
                </small>
            </a>
        <?php endforeach; ?>
        <?php if (empty($exams)): ?>
            <div class="empty-state">No published exams yet.</div>
        <?php endif; ?>
    </div>
</section>
