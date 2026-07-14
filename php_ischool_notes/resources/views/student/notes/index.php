<?php
$completedNotes = 0;
$teacherNotes = 0;

foreach (($notes ?? []) as $note) {
    if (! empty($note['is_teacher_note'])) {
        $teacherNotes++;
    }

    if (! empty($note['is_teacher_note']) && (int) ($note['completion_percent'] ?? 0) >= 100) {
        $completedNotes++;
    }
}
?>

<section class="workspace-hero learner-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow">Learner workspace</span>
        <h2>My Notes</h2>
        <p>Create study notes by subject, chapter, and topic. Attach images, PDFs, videos, links, and track reading progress.</p>
        <div class="hero-stat-line">
            <span><strong><?= e((string) count($notes ?? [])) ?></strong> notes</span>
            <span><strong><?= e((string) $teacherNotes) ?></strong> teacher notes</span>
            <span><strong><?= e((string) $completedNotes) ?></strong> complete</span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong><?= e((string) count($notes ?? [])) ?></strong><small>Notes</small></span>
        <a class="primary-link icon-button" href="/student/notes/create"><?= ui_icon('plus') ?><span>New Note</span></a>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success"><?= e((string) $flash) ?></div>
<?php endif; ?>

<section class="summary-grid compact-summary">
    <div class="summary-card metric-card accent-blue">
        <span class="metric-icon"><?= ui_icon('notes') ?></span>
        <span>Total Notes</span>
        <strong><?= e((string) count($notes ?? [])) ?></strong>
        <small>Saved learning records</small>
    </div>
    <div class="summary-card metric-card accent-green">
        <span class="metric-icon"><?= ui_icon('mark') ?></span>
        <span>Teacher Notes</span>
        <strong><?= e((string) $teacherNotes) ?></strong>
        <small><?= e((string) $completedNotes) ?> fully read</small>
    </div>
    <a class="summary-card metric-card accent-amber" href="/student/subjects">
        <span class="metric-icon"><?= ui_icon('classes') ?></span>
        <span>Subjects</span>
        <strong>Open</strong>
        <small>Browse by learning area</small>
    </a>
    <a class="summary-card metric-card accent-red" href="/student/assignments">
        <span class="metric-icon"><?= ui_icon('assignments') ?></span>
        <span>Use Notes</span>
        <strong>Revise</strong>
        <small>Prepare for work due</small>
    </a>
</section>

<section class="panel">
    <div class="panel-header">
        <h2>Recent Notes</h2>
    </div>
    <div class="list-stack">
        <?php foreach (($notes ?? []) as $note): ?>
            <?php $content = decode_json($note['content'] ?? null); ?>
            <?php $isTeacherNote = ! empty($note['is_teacher_note']); ?>
            <a class="list-row note-row learner-list-row" href="/student/notes/<?= e((string) $note['id']) ?>">
                <span class="metric-icon"><?= ui_icon('notes') ?></span>
                <span>
                    <?= e($note['title']) ?>
                    <?php if ($isTeacherNote): ?>
                        <em class="status-badge inline">Teacher note</em>
                    <?php endif; ?>
                    <?php if ($isTeacherNote && ($note['completion_percent'] ?? 0) >= 100): ?>
                        <?= status_badge('marked', 'Complete') ?>
                    <?php endif; ?>
                    <small><?= e((string) ($content['summary'] ?? '')) ?></small>
                </span>
                <small>
                    <?= e($note['subject_name']) ?>
                    <?= $note['topic_title'] ? ' · ' . e($note['topic_title']) : '' ?>
                    · v<?= e((string) $note['current_version']) ?>
                    · <?= $isTeacherNote ? e((string) ($note['completion_percent'] ?? 0)) . '% read' : 'personal note' ?>
                </small>
                <?php if ($isTeacherNote): ?>
                    <span class="learning-progress" aria-hidden="true"><span style="width: <?= e((string) max(0, min(100, (int) ($note['completion_percent'] ?? 0)))) ?>%"></span></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
        <?php if (empty($notes)): ?>
            <a class="empty-state" href="/student/notes/create">No notes yet. Create your first note.</a>
        <?php endif; ?>
    </div>
</section>
