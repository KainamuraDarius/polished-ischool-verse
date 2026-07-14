<?php
$totalNotes = count($notes ?? []);
$startedNotes = 0;
$completedNotes = 0;
$totalMinutes = 0;
$classNames = [];

foreach (($notes ?? []) as $note) {
    $progress = (int) ($note['completion_percent'] ?? 0);
    $totalMinutes += (int) ceil(max(0, (int) ($note['time_spent_seconds'] ?? 0)) / 60);
    $classNames[(string) ($note['class_name'] ?? 'Class stream')] = true;

    if ($progress > 0) {
        $startedNotes++;
    }

    if ($progress >= 100) {
        $completedNotes++;
    }
}
?>

<section class="workspace-hero teacher-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow">Teacher-created resources</span>
        <h2>Created Notes</h2>
        <p>Review every learner copy created from your guided class notes and monitor reading progress per learner.</p>
        <div class="hero-stat-line">
            <span><strong><?= e((string) $totalNotes) ?></strong> learner copies</span>
            <span><strong><?= e((string) count($classNames)) ?></strong> class streams</span>
            <span><strong><?= e((string) $startedNotes) ?></strong> started</span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong><?= e((string) $totalNotes) ?></strong><small>Notes</small></span>
        <a class="secondary-link icon-button" href="/teacher/classes"><?= ui_icon('classes') ?><span>My Classes</span></a>
        <a class="primary-link icon-button" href="/teacher/notes/create"><?= ui_icon('plus') ?><span>Create Note</span></a>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success"><?= e((string) $flash) ?></div>
<?php endif; ?>
<?php if (! empty($error)): ?>
    <div class="notice error"><?= e((string) $error) ?></div>
<?php endif; ?>

<section class="summary-grid compact-summary">
    <div class="summary-card metric-card accent-blue">
        <span class="metric-icon"><?= ui_icon('notes') ?></span>
        <span>Total Copies</span>
        <strong><?= e((string) $totalNotes) ?></strong>
        <small>Teacher notes given to learners</small>
    </div>
    <div class="summary-card metric-card accent-green">
        <span class="metric-icon"><?= ui_icon('mark') ?></span>
        <span>Started Reading</span>
        <strong><?= e((string) $startedNotes) ?></strong>
        <small><?= e((string) $completedNotes) ?> completed</small>
    </div>
    <div class="summary-card metric-card accent-amber">
        <span class="metric-icon"><?= ui_icon('exams') ?></span>
        <span>Reading Time</span>
        <strong><?= e((string) $totalMinutes) ?></strong>
        <small>Total learner minutes</small>
    </div>
    <a class="summary-card metric-card accent-red" href="/teacher/notes/create">
        <span class="metric-icon"><?= ui_icon('plus') ?></span>
        <span>Create</span>
        <strong>Note</strong>
        <small>Send resources to a class stream</small>
    </a>
</section>

<section class="panel">
    <div class="panel-header">
        <h2>Previously Created Notes</h2>
        <a href="/teacher/notes/create">Create new</a>
    </div>
    <div class="list-stack">
        <?php foreach (($notes ?? []) as $note): ?>
            <?php
            $progress = max(0, min(100, (int) ($note['completion_percent'] ?? 0)));
            $position = decode_json($note['last_position'] ?? null);
            $furthestPage = max(0, (int) ($position['furthest_page'] ?? 0));
            $totalPages = max(0, (int) ($position['total_pages'] ?? 0));
            $minutesRead = (int) ceil(max(0, (int) ($note['time_spent_seconds'] ?? 0)) / 60);
            $readLabel = $progress > 0
                ? $progress . '% read' . ($totalPages > 0 ? ' · page ' . $furthestPage . '/' . $totalPages : '')
                : 'Not opened yet';
            ?>
            <div class="list-row note-row management-row teacher-created-note-row">
                <div class="row-main">
                    <span>
                        <?= e($note['title']) ?>
                        <em class="status-badge inline">Teacher note</em>
                        <?php if ($progress >= 100): ?>
                            <?= status_badge('marked', 'Complete') ?>
                        <?php endif; ?>
                        <small>
                            <?= e((string) ($note['class_name'] ?? 'Class stream')) ?>
                            · <?= e((string) ($note['subject_name'] ?? 'Subject')) ?>
                            <?= ! empty($note['topic_title']) ? ' · ' . e((string) $note['topic_title']) : '' ?>
                        </small>
                    </span>
                    <small>
                        Learner: <?= e((string) ($note['student_name'] ?? 'Learner')) ?>
                        · <?= e((string) ($note['school_login_id'] ?? '')) ?>
                        · <?= e($readLabel) ?>
                        · <?= e((string) $minutesRead) ?> min
                        · last read <?= e(short_datetime($note['last_read_at'] ?? null)) ?>
                    </small>
                    <span class="learning-progress teacher-progress" aria-hidden="true"><span style="width: <?= e((string) $progress) ?>%"></span></span>
                </div>
                <div class="row-actions">
                    <a class="secondary-link compact-link" href="/teacher/notes/<?= e((string) $note['id']) ?>/edit">Edit</a>
                    <form class="inline-form" method="post" action="/teacher/notes/<?= e((string) $note['id']) ?>/archive">
                        <?= csrf_field() ?>
                        <button class="danger-button compact-button" type="submit" data-confirm-submit="Archive this note copy for the learner?">Archive</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (empty($notes)): ?>
            <a class="empty-state" href="/teacher/notes/create">No teacher-created notes yet. Create a guided note for one of your class streams.</a>
        <?php endif; ?>
    </div>
</section>
