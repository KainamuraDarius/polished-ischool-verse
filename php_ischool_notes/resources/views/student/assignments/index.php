<?php
$pending = count(array_filter(($assignments ?? []), static fn (array $assignment): bool => ($assignment['answer_status'] ?? '') !== 'submitted' && ($assignment['availability_status'] ?? 'open') === 'open'));
$scheduled = count(array_filter(($assignments ?? []), static fn (array $assignment): bool => ($assignment['availability_status'] ?? '') === 'scheduled'));
$submitted = count(array_filter(($assignments ?? []), static fn (array $assignment): bool => ($assignment['answer_status'] ?? '') === 'submitted'));
$activeGroups = array_values(array_filter(array_map(static fn (array $group): string => (string) ($group['display_name'] ?? ''), $active_groups ?? [])));
$activeGroupLabel = ! empty($activeGroups) ? implode(', ', $activeGroups) : 'No active stream assigned';
$emptyMessage = ! empty($activeGroups)
    ? 'No published assignments yet for ' . $activeGroupLabel . '.'
    : 'No active class stream is assigned to this learner yet.';
?>

<section class="workspace-hero learner-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow">Learner workspace</span>
        <h2>Assignments</h2>
        <p>Open work from your teachers, save progress, attach evidence, and submit when ready.</p>
        <div class="hero-stat-line">
            <span><strong><?= e((string) $pending) ?></strong> to do</span>
            <span><strong><?= e((string) $scheduled) ?></strong> scheduled</span>
            <span><strong><?= e((string) max(0, $submitted)) ?></strong> submitted</span>
            <span><strong><?= e((string) count($assignments ?? [])) ?></strong> total</span>
            <span><strong><?= e($activeGroupLabel) ?></strong> active stream</span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong><?= e((string) $pending) ?></strong><small>To do</small></span>
        <a class="secondary-link icon-button" href="/student/notes"><?= ui_icon('notes') ?><span>Revise Notes</span></a>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success"><?= e((string) $flash) ?></div>
<?php endif; ?>

<section class="summary-grid compact-summary">
    <div class="summary-card metric-card accent-red">
        <span class="metric-icon"><?= ui_icon('assignments') ?></span>
        <span>To Do</span>
        <strong><?= e((string) $pending) ?></strong>
        <small>Needs learner action</small>
    </div>
    <div class="summary-card metric-card accent-green">
        <span class="metric-icon"><?= ui_icon('mark') ?></span>
        <span>Submitted</span>
        <strong><?= e((string) max(0, $submitted)) ?></strong>
        <small>Locked for marking</small>
    </div>
    <div class="summary-card metric-card accent-blue">
        <span class="metric-icon"><?= ui_icon('classes') ?></span>
        <span>Total</span>
        <strong><?= e((string) count($assignments ?? [])) ?></strong>
        <small>Published assignments</small>
    </div>
    <a class="summary-card metric-card accent-amber" href="/student/notes">
        <span class="metric-icon"><?= ui_icon('notes') ?></span>
        <span>Prepare</span>
        <strong>Notes</strong>
        <small>Revise before submitting</small>
    </a>
</section>

<section class="panel">
    <div class="panel-header">
        <h2>Available Assignments</h2>
    </div>
    <div class="list-stack">
        <?php foreach (($assignments ?? []) as $assignment): ?>
            <?php $isSubmitted = ($assignment['answer_status'] ?? '') === 'submitted'; ?>
            <?php $state = assignment_state($assignment); ?>
            <a class="list-row assignment-row learner-list-row learner-task-row <?= $isSubmitted ? 'is-submitted' : 'needs-action-row' ?>" href="/student/assignments/<?= e((string) $assignment['id']) ?>">
                <span class="metric-icon"><?= ui_icon('assignments') ?></span>
                <span>
                    <?= e($assignment['title']) ?>
                    <?php if ($state === 'scheduled'): ?>
                        <?= status_badge('scheduled') ?>
                    <?php elseif ($state === 'closed'): ?>
                        <?= status_badge('closed') ?>
                    <?php elseif (! $isSubmitted): ?>
                        <?= status_badge('active', 'Started') ?>
                    <?php else: ?>
                        <?= status_badge('submitted') ?>
                    <?php endif; ?>
                </span>
                <small>
                    <?= e($assignment['subject_name']) ?>
                    · <?= e((string) ($assignment['class_name'] ?? 'All learners')) ?>
                    <?php if (! empty($assignment['available_from'])): ?>
                        · opens <?= e(short_datetime($assignment['available_from'])) ?>
                    <?php endif; ?>
                    <?= $assignment['due_at'] ? ' · due ' . e(short_datetime($assignment['due_at'])) : '' ?>
                    · <?= e(str_replace('_', ' ', (string) $assignment['answer_status'])) ?>
                </small>
            </a>
        <?php endforeach; ?>
        <?php if (empty($assignments)): ?>
            <div class="empty-state"><?= e($emptyMessage) ?></div>
        <?php endif; ?>
    </div>
</section>
