<?php
$opensAt = ! empty($exam['starts_at']) ? short_datetime($exam['starts_at']) : null;
$closesAt = ! empty($exam['ends_at']) ? short_datetime($exam['ends_at']) : null;
$state = (string) ($state ?? 'scheduled');
$isMissed = $state === 'missed';
?>

<section class="exam-hero learner-exam-hero premium-hero">
    <div>
        <span class="eyebrow"><?= e($exam['subject_name']) ?></span>
        <h2><?= e($exam['title']) ?></h2>
        <p>
            <?= $isMissed ? 'This exam window closed before you opened the paper.' : 'This exam is scheduled and cannot be opened before its start time.' ?>
        </p>
        <div class="hero-stat-line">
            <span><strong><?= $opensAt ? e($opensAt) : 'Later' ?></strong> opens</span>
            <span><strong><?= e((string) $exam['duration_minutes']) ?></strong> minutes</span>
            <?php if ($closesAt): ?>
                <span><strong><?= e($closesAt) ?></strong> closes</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="exam-status">
        <span class="hero-seal"><strong>E</strong><small><?= $isMissed ? 'Missed' : 'Scheduled' ?></small></span>
        <a class="secondary-link icon-button" href="/student/exams"><?= ui_icon('exams') ?><span>Back to exams</span></a>
    </div>
</section>

<section class="summary-grid compact-summary">
    <div class="summary-card metric-card accent-blue">
        <span class="metric-icon"><?= ui_icon('exams') ?></span>
        <span>Opens</span>
        <strong><?= $opensAt ? e($opensAt) : 'Later' ?></strong>
        <small>Start time</small>
    </div>
    <div class="summary-card metric-card accent-red">
        <span class="metric-icon"><?= ui_icon('archive') ?></span>
        <span>Closes</span>
        <strong><?= $closesAt ? e($closesAt) : 'Unset' ?></strong>
        <small><?= $isMissed ? 'Missed window' : 'Auto-submit time' ?></small>
    </div>
    <div class="summary-card metric-card accent-amber">
        <span class="metric-icon"><?= ui_icon('exams') ?></span>
        <span>Duration</span>
        <strong><?= e((string) $exam['duration_minutes']) ?></strong>
        <small>Minutes</small>
    </div>
    <a class="summary-card metric-card accent-green" href="/student/notes">
        <span class="metric-icon"><?= ui_icon('notes') ?></span>
        <span>Prepare</span>
        <strong>Notes</strong>
        <small>Revise before opening</small>
    </a>
</section>

<section class="panel">
    <div class="list-stack">
        <?php if ($opensAt): ?>
            <div class="list-row">
                <span>Opens</span>
                <small><?= e($opensAt) ?></small>
            </div>
        <?php endif; ?>
        <?php if ($closesAt): ?>
            <div class="list-row">
                <span>Closes</span>
                <small><?= e($closesAt) ?></small>
            </div>
        <?php endif; ?>
        <div class="list-row">
            <span>Duration</span>
            <small><?= e((string) $exam['duration_minutes']) ?> minutes</small>
        </div>
    </div>
</section>
