<?php
$opensAt = short_datetime($assignment['available_from'] ?? null);
$dueAt = short_datetime($assignment['due_at'] ?? null);
$state = (string) ($state ?? 'scheduled');
$isClosed = $state === 'closed';
?>

<section class="workspace-hero learner-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow"><?= e($assignment['subject_name']) ?> · <?= e((string) ($assignment['class_name'] ?? 'All learners')) ?></span>
        <h2><?= e($assignment['title']) ?></h2>
        <p><?= $isClosed ? 'This assignment is closed for new learner work.' : 'This assignment is scheduled and will open at the start time.' ?></p>
        <div class="hero-stat-line">
            <span><strong><?= e($opensAt) ?></strong> opens</span>
            <span><strong><?= e($dueAt) ?></strong> due</span>
            <span><?= status_badge($isClosed ? 'closed' : 'scheduled') ?></span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong>A</strong><small><?= $isClosed ? 'Closed' : 'Soon' ?></small></span>
        <a class="secondary-link icon-button" href="/student/assignments"><?= ui_icon('assignments') ?><span>Back</span></a>
    </div>
</section>

<section class="summary-grid compact-summary">
    <div class="summary-card metric-card accent-blue">
        <span class="metric-icon"><?= ui_icon('assignments') ?></span>
        <span>Opens</span>
        <strong><?= e($opensAt) ?></strong>
        <small>Start time</small>
    </div>
    <div class="summary-card metric-card accent-red">
        <span class="metric-icon"><?= ui_icon('archive') ?></span>
        <span>Due</span>
        <strong><?= e($dueAt) ?></strong>
        <small><?= $isClosed ? 'Closed window' : 'Submission deadline' ?></small>
    </div>
    <a class="summary-card metric-card accent-green" href="/student/notes">
        <span class="metric-icon"><?= ui_icon('notes') ?></span>
        <span>Prepare</span>
        <strong>Notes</strong>
        <small>Revise before opening</small>
    </a>
</section>
