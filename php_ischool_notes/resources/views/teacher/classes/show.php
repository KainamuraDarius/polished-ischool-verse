<section class="workspace-hero teacher-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow"><?= e($class['code']) ?></span>
        <h2><?= e($class['display_name']) ?></h2>
        <p>
            <?= e($class['name']) ?>,
            <?= e((string) ($class['learner_count'] ?? 0)) ?> learners,
            <?= e((string) ($class['chapter_count'] ?? 0)) ?> chapters,
            <?= e((string) ($class['topic_count'] ?? 0)) ?> topics,
            <?= e((string) ($class['note_count'] ?? 0)) ?> learner notes
        </p>
        <div class="hero-stat-line">
            <span><strong><?= e((string) ($class['learner_count'] ?? 0)) ?></strong> learners</span>
            <span><strong><?= e((string) ($class['chapter_count'] ?? 0)) ?></strong> chapters</span>
            <span><strong><?= e((string) ($class['topic_count'] ?? 0)) ?></strong> topics</span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong><?= e(substr((string) $class['code'], 0, 2)) ?></strong><small>Class</small></span>
        <a class="secondary-link icon-button" href="/teacher/classes"><?= ui_icon('classes') ?><span>Classes</span></a>
        <a class="primary-link icon-button" href="/teacher/notes/create?class_id=<?= e((string) $class['id']) ?>"><?= ui_icon('notes') ?><span>Create Note</span></a>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success"><?= e((string) $flash) ?></div>
<?php endif; ?>
<?php if (! empty($error)): ?>
    <div class="notice error"><?= e((string) $error) ?></div>
<?php endif; ?>

<section class="summary-grid">
    <a class="summary-card accent-green" href="/teacher/assignments/create?class_id=<?= e((string) $class['id']) ?>">
        <span class="metric-icon"><?= ui_icon('assignments') ?></span>
        <span>Assignments</span>
        <strong><?= e((string) ($class['assignment_count'] ?? 0)) ?></strong>
        <small>Create or review work</small>
    </a>
    <a class="summary-card accent-amber" href="/teacher/exams/create?class_id=<?= e((string) $class['id']) ?>">
        <span class="metric-icon"><?= ui_icon('exams') ?></span>
        <span>Exams</span>
        <strong><?= e((string) ($class['exam_count'] ?? 0)) ?></strong>
        <small>Timed assessments</small>
    </a>
    <a class="summary-card accent-blue" href="/teacher/notes/create?class_id=<?= e((string) $class['id']) ?>">
        <span class="metric-icon"><?= ui_icon('notes') ?></span>
        <span>Notes</span>
        <strong><?= e((string) ($class['note_count'] ?? 0)) ?></strong>
        <small>Class-stream learner copies</small>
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
                    <small><?= e((string) ($chapter['topic_count'] ?? 0)) ?> topics</small>
                </div>
            <?php endforeach; ?>
            <?php if (empty($chapters)): ?>
                <div class="empty-state">No chapters have been added for this workspace yet.</div>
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
                <div class="empty-state">No topics have been added for this workspace yet.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="panel-grid">
    <div class="panel">
        <div class="panel-header">
            <h2>Class Notes</h2>
            <span class="panel-actions">
                <a href="/teacher/notes">All created notes</a>
                <a href="/teacher/notes/create?class_id=<?= e((string) $class['id']) ?>">Create</a>
            </span>
        </div>
        <div class="list-stack">
            <?php foreach (($notes ?? []) as $note): ?>
                <?php
                $canManage = ! empty($note['can_manage']);
                $position = $canManage ? decode_json($note['last_position'] ?? null) : [];
                $furthestPage = max(0, (int) ($position['furthest_page'] ?? 0));
                $totalPages = max(0, (int) ($position['total_pages'] ?? 0));
                $minutesRead = (int) ceil(max(0, (int) ($note['time_spent_seconds'] ?? 0)) / 60);
                ?>
                <div class="list-row note-row management-row">
                    <div class="row-main">
                        <span>
                            <?= e($note['title']) ?>
                            <?php if ($canManage): ?>
                                <em class="status-badge inline">Teacher note</em>
                            <?php else: ?>
                                <em class="status-badge inline status-draft">Learner note</em>
                            <?php endif; ?>
                            <small><?= e($note['student_name']) ?> · <?= e($note['school_login_id']) ?> · <?= e($class['display_name']) ?></small>
                        </span>
                        <small>
                            <?= $note['topic_title'] ? e($note['topic_title']) . ' · ' : '' ?>
                            v<?= e((string) $note['current_version']) ?>
                            <?php if ($canManage): ?>
                                · <?= e((string) ($note['completion_percent'] ?? 0)) ?>% read
                                <?= $totalPages > 0 ? ' · page ' . e((string) $furthestPage) . '/' . e((string) $totalPages) : '' ?>
                                · <?= e((string) $minutesRead) ?> min
                                · last read <?= e(short_datetime($note['last_read_at'] ?? null)) ?>
                            <?php else: ?>
                                · personal learner note
                            <?php endif; ?>
                        </small>
                        <?php if ($canManage): ?>
                            <span class="learning-progress teacher-progress" aria-hidden="true"><span style="width: <?= e((string) max(0, min(100, (int) ($note['completion_percent'] ?? 0)))) ?>%"></span></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($canManage): ?>
                        <div class="row-actions">
                            <a class="secondary-link compact-link" href="/teacher/notes/<?= e((string) $note['id']) ?>/edit">Edit</a>
                            <form class="inline-form" method="post" action="/teacher/notes/<?= e((string) $note['id']) ?>/archive">
                                <?= csrf_field() ?>
                                <button class="danger-button compact-button" type="submit" data-confirm-submit="Archive this note copy for the learner?">Archive</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php if (empty($notes)): ?>
                <a class="empty-state" href="/teacher/notes/create?class_id=<?= e((string) $class['id']) ?>">No class notes yet. Create one for <?= e($class['display_name']) ?>.</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h2>Assignments</h2>
            <a href="/teacher/assignments/create?class_id=<?= e((string) $class['id']) ?>">Create</a>
        </div>
        <div class="list-stack">
            <?php foreach (($assignments ?? []) as $assignment): ?>
                <div class="list-row management-row">
                    <a class="row-main" href="/teacher/assignments/<?= e((string) $assignment['id']) ?>/submissions">
                        <span>
                            <?= e($assignment['title']) ?>
                            <?= status_badge((string) $assignment['status']) ?>
                        </span>
                        <small><?= e((string) ($assignment['submitted_count'] ?? 0)) ?> submitted</small>
                    </a>
                    <div class="row-actions">
                        <a class="secondary-link compact-link" href="/teacher/assignments/<?= e((string) $assignment['id']) ?>/edit">Edit</a>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($assignments)): ?>
                <div class="empty-state">No assignments for this class and stream.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="panel">
    <div class="panel-header">
        <h2>Exams</h2>
        <a href="/teacher/exams/create?class_id=<?= e((string) $class['id']) ?>">Create</a>
    </div>
    <div class="list-stack">
        <?php foreach (($exams ?? []) as $exam): ?>
            <?php $submitted = (int) ($exam['submitted_count'] ?? 0); ?>
            <div class="list-row management-row">
                <a class="row-main" href="/teacher/exams/<?= e((string) $exam['id']) ?>/edit">
                        <span>
                            <?= e($exam['title']) ?>
                            <?= $submitted > 0 ? status_badge('submitted', $submitted . ' submitted') : status_badge(exam_state($exam)) ?>
                        </span>
                    <small>
                        <?= e((string) $exam['duration_minutes']) ?> min
                        · <?= e((string) $submitted) ?> submitted
                    </small>
                </a>
                <div class="row-actions">
                    <?php if ($submitted > 0): ?>
                        <a class="primary-link compact-link" href="/teacher/exams/<?= e((string) $exam['id']) ?>/attempts">View Attempts</a>
                    <?php endif; ?>
                    <a class="secondary-link compact-link" href="/teacher/exams/<?= e((string) $exam['id']) ?>/edit">Edit</a>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (empty($exams)): ?>
            <div class="empty-state">No exams for this class and stream.</div>
        <?php endif; ?>
    </div>
</section>
