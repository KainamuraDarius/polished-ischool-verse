<?php
$totalChapters = 0;
$totalTopics = 0;
$totalNotes = 0;

foreach (($subjects ?? []) as $subject) {
    $totalChapters += (int) ($subject['chapter_count'] ?? 0);
    $totalTopics += (int) ($subject['topic_count'] ?? 0);
    $totalNotes += (int) ($subject['note_count'] ?? 0);
}
?>

<section class="workspace-hero learner-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow">Learner workspace</span>
        <h2>My Subjects</h2>
        <p>Browse the subjects available to your class and stream, then open chapters, topics, and notes.</p>
        <div class="hero-stat-line">
            <span><strong><?= e((string) count($subjects ?? [])) ?></strong> subjects</span>
            <span><strong><?= e((string) $totalChapters) ?></strong> chapters</span>
            <span><strong><?= e((string) $totalNotes) ?></strong> notes</span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong><?= e((string) count($subjects ?? [])) ?></strong><small>Subjects</small></span>
        <a class="primary-link icon-button" href="/student/notes/create"><?= ui_icon('plus') ?><span>New Note</span></a>
    </div>
</section>

<section class="summary-grid compact-summary">
    <div class="summary-card metric-card accent-blue">
        <span class="metric-icon"><?= ui_icon('classes') ?></span>
        <span>Chapters</span>
        <strong><?= e((string) $totalChapters) ?></strong>
        <small>Senior-level learning blocks</small>
    </div>
    <div class="summary-card metric-card accent-green">
        <span class="metric-icon"><?= ui_icon('notes') ?></span>
        <span>Topics</span>
        <strong><?= e((string) $totalTopics) ?></strong>
        <small>Revision focus areas</small>
    </div>
    <div class="summary-card metric-card accent-amber">
        <span class="metric-icon"><?= ui_icon('notes') ?></span>
        <span>My Notes</span>
        <strong><?= e((string) $totalNotes) ?></strong>
        <small>Saved in these subjects</small>
    </div>
    <a class="summary-card metric-card accent-red" href="/student/assignments">
        <span class="metric-icon"><?= ui_icon('assignments') ?></span>
        <span>Next Step</span>
        <strong>Open</strong>
        <small>Check assignments</small>
    </a>
</section>

<section class="subject-grid">
    <?php foreach (($subjects ?? []) as $subject): ?>
        <a class="subject-card elevated-workspace-card learner-subject-card" href="/student/subjects/<?= e((string) $subject['id']) ?>">
            <span class="subject-card-top">
                <span class="metric-icon"><?= ui_icon('classes') ?></span>
                <small><?= e($subject['department'] ?: 'Learning area') ?></small>
            </span>
            <span class="workspace-card-kicker"><?= e($subject['code']) ?></span>
            <strong><?= e($subject['name']) ?></strong>
            <div class="subject-metrics">
                <span><?= e((string) ($subject['chapter_count'] ?? 0)) ?> chapters</span>
                <span><?= e((string) ($subject['topic_count'] ?? 0)) ?> topics</span>
                <span><?= e((string) ($subject['note_count'] ?? 0)) ?> notes</span>
            </div>
            <span class="card-action">Open subject</span>
        </a>
    <?php endforeach; ?>

    <?php if (empty($subjects)): ?>
        <div class="empty-state wide-empty">No subjects have been assigned to this learner yet.</div>
    <?php endif; ?>
</section>
