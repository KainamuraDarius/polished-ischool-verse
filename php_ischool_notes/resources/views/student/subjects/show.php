<section class="workspace-hero learner-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow"><?= e($subject['code']) ?></span>
        <h2><?= e($subject['name']) ?></h2>
        <p>
            <?= e((string) ($subject['chapter_count'] ?? 0)) ?> chapters,
            <?= e((string) ($subject['topic_count'] ?? 0)) ?> topics,
            <?= e((string) ($subject['note_count'] ?? 0)) ?> learner notes
            <?= ! empty($subject['class_streams']) ? ' · ' . e($subject['class_streams']) : '' ?>
        </p>
        <div class="hero-stat-line">
            <span><strong><?= e((string) ($subject['chapter_count'] ?? 0)) ?></strong> chapters</span>
            <span><strong><?= e((string) ($subject['topic_count'] ?? 0)) ?></strong> topics</span>
            <span><strong><?= e((string) ($subject['note_count'] ?? 0)) ?></strong> notes</span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong><?= e(substr((string) $subject['code'], 0, 2)) ?></strong><small>Subject</small></span>
        <a class="secondary-link icon-button" href="/student/subjects"><?= ui_icon('classes') ?><span>Subjects</span></a>
        <a class="primary-link icon-button" href="/student/notes/create"><?= ui_icon('plus') ?><span>New Note</span></a>
    </div>
</section>

<section class="summary-grid compact-summary">
    <div class="summary-card metric-card accent-blue">
        <span class="metric-icon"><?= ui_icon('classes') ?></span>
        <span>Chapters</span>
        <strong><?= e((string) ($subject['chapter_count'] ?? 0)) ?></strong>
        <small>Organized by senior level</small>
    </div>
    <div class="summary-card metric-card accent-green">
        <span class="metric-icon"><?= ui_icon('notes') ?></span>
        <span>Topics</span>
        <strong><?= e((string) ($subject['topic_count'] ?? 0)) ?></strong>
        <small>Study focus points</small>
    </div>
    <div class="summary-card metric-card accent-amber">
        <span class="metric-icon"><?= ui_icon('notes') ?></span>
        <span>My Notes</span>
        <strong><?= e((string) ($subject['note_count'] ?? 0)) ?></strong>
        <small>Personal revision work</small>
    </div>
    <a class="summary-card metric-card accent-red" href="/student/notes/create">
        <span class="metric-icon"><?= ui_icon('plus') ?></span>
        <span>Create</span>
        <strong>Note</strong>
        <small>Capture what you learn</small>
    </a>
</section>

<section class="panel-grid">
    <div class="panel">
        <div class="panel-header">
            <h2>Learning Map</h2>
        </div>
        <div class="list-stack">
            <?php foreach (($chapters ?? []) as $chapter): ?>
                <div class="list-row study-row">
                    <span>
                        <?= e($chapter['title']) ?>
                        <small><?= e(senior_level_label($chapter['form_level'])) ?><?= $chapter['term'] ? ' · ' . e($chapter['term']) : '' ?></small>
                    </span>
                    <small>
                        <?= e((string) ($chapter['topic_count'] ?? 0)) ?> topics
                    </small>
                </div>
            <?php endforeach; ?>
            <?php if (empty($chapters)): ?>
                <div class="empty-state">No chapters have been added to this subject yet.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h2>Topics</h2>
        </div>
        <div class="list-stack">
            <?php foreach (($topics ?? []) as $topic): ?>
                <div class="list-row study-row">
                    <span>
                        <?= e($topic['title']) ?>
                        <small><?= e($topic['chapter_title']) ?></small>
                    </span>
                    <small><?= e(senior_level_label($topic['form_level'])) ?></small>
                </div>
            <?php endforeach; ?>
            <?php if (empty($topics)): ?>
                <div class="empty-state">No topics have been added to this subject yet.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="panel">
    <div class="panel-header">
        <h2>My Notes in <?= e($subject['name']) ?></h2>
        <a class="secondary-link" href="/student/notes">All Notes</a>
    </div>
    <div class="list-stack">
        <?php foreach (($notes ?? []) as $note): ?>
            <?php $isTeacherNote = ! empty($note['is_teacher_note']); ?>
            <a class="list-row note-row learner-list-row" href="/student/notes/<?= e((string) $note['id']) ?>">
                <span class="metric-icon"><?= ui_icon('notes') ?></span>
                <span>
                    <?= e($note['title']) ?>
                    <?php if ($isTeacherNote): ?>
                        <em class="status-badge inline">Teacher note</em>
                    <?php endif; ?>
                    <small><?= $note['topic_title'] ? e($note['topic_title']) : 'General note' ?></small>
                </span>
                <small>
                    <?= $isTeacherNote ? e((string) ($note['completion_percent'] ?? 0)) . '% read' : 'Personal note' ?>
                </small>
                <?php if ($isTeacherNote): ?>
                    <span class="learning-progress" aria-hidden="true"><span style="width: <?= e((string) max(0, min(100, (int) ($note['completion_percent'] ?? 0)))) ?>%"></span></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
        <?php if (empty($notes)): ?>
            <a class="empty-state" href="/student/notes/create">No notes for this subject yet. Create one.</a>
        <?php endif; ?>
    </div>
</section>
