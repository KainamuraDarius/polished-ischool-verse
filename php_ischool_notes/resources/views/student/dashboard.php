<?php
$pendingAssignments = (int) ($pending_assignments_count ?? 0);
$pendingExams = (int) ($pending_exams_count ?? 0);
$learnerName = (string) ($user['name'] ?? 'Learner');
$assignmentText = $pendingAssignments === 1 ? 'assignment' : 'assignments';
$examText = $pendingExams === 1 ? 'exam' : 'exams';
$letters = preg_replace('/[^A-Za-z]/', '', $learnerName) ?: 'ST';
$initials = strtoupper(substr($letters, 0, 2));
$activeGroups = array_values(array_filter(array_map(static fn (array $group): string => (string) ($group['display_name'] ?? ''), $active_groups ?? [])));
$activeGroupLabel = ! empty($activeGroups) ? implode(', ', $activeGroups) : 'No active stream';
$assignmentEmptyMessage = ! empty($activeGroups)
    ? 'No published assignments for ' . $activeGroupLabel . '.'
    : 'No active class stream is assigned to this learner yet.';
$examEmptyMessage = ! empty($activeGroups)
    ? 'No published exams for ' . $activeGroupLabel . ' yet.'
    : 'No active class stream is assigned to this learner yet.';
$dashboardLimit = 4;
$subjectItems = is_array($subjects ?? null) ? $subjects : [];
$assignmentItems = is_array($assignments ?? null) ? $assignments : [];
$noteItems = is_array($notes ?? null) ? $notes : [];
$examItems = is_array($exams ?? null) ? $exams : [];
$visibleSubjects = array_slice($subjectItems, 0, $dashboardLimit);
$visibleAssignments = array_slice($assignmentItems, 0, $dashboardLimit);
$visibleNotes = array_slice($noteItems, 0, $dashboardLimit);
$visibleExams = array_slice($examItems, 0, $dashboardLimit);
$moreSubjects = max(0, count($subjectItems) - count($visibleSubjects));
$moreAssignments = max(0, count($assignmentItems) - count($visibleAssignments));
$moreNotes = max(0, count($noteItems) - count($visibleNotes));
$moreExams = max(0, count($examItems) - count($visibleExams));
?>

<section class="workspace-hero learner-hero premium-hero dashboard-hero-card">
    <div class="dashboard-hero-top">
        <div class="hero-copy dashboard-primary-copy">
            <h1>Good day, <?= e($learnerName) ?></h1>
            <p>Track notes, assignments, feedback, and timed exams from one clean workspace.</p>
        </div>
        <div class="dashboard-user-line">
            <span class="user-avatar"><?= e($initials) ?></span>
            <span>
                <strong><?= e($learnerName) ?></strong>
                <small>Student · <?= e((string) ($user['login_id'] ?? '')) ?> · <?= e($activeGroupLabel) ?></small>
            </span>
        </div>
    </div>

    <div class="dashboard-hero-body dashboard-hero-actions-row">
        <div class="hero-actions dashboard-action-cluster">
            <?php if ($pendingAssignments > 0): ?>
                <a class="secondary-link icon-button" href="/student/assignments"><?= ui_icon('assignments') ?><span><?= e((string) $pendingAssignments) ?> <?= e($assignmentText) ?></span></a>
            <?php endif; ?>
            <?php if ($pendingExams > 0): ?>
                <a class="secondary-link icon-button" href="/student/exams"><?= ui_icon('exams') ?><span><?= e((string) $pendingExams) ?> <?= e($examText) ?></span></a>
            <?php endif; ?>
            <a class="primary-link icon-button" href="/student/notes/create"><?= ui_icon('plus') ?><span>New Note</span></a>
        </div>
    </div>

    <div class="dashboard-hero-metrics">
        <a class="hero-metric-tile" href="/student/subjects">
            <span class="metric-icon"><?= ui_icon('classes') ?></span>
            <span>
                <strong><?= e((string) count($subjects ?? [])) ?></strong>
                <small>Subjects</small>
            </span>
        </a>
        <a class="hero-metric-tile" href="/student/notes">
            <span class="metric-icon"><?= ui_icon('notes') ?></span>
            <span>
                <strong><?= e((string) count($notes ?? [])) ?></strong>
                <small>Recent notes</small>
            </span>
        </a>
        <a class="hero-metric-tile <?= $pendingAssignments > 0 ? 'hero-metric-urgent' : '' ?>" href="/student/assignments">
            <span class="metric-icon"><?= ui_icon('assignments') ?></span>
            <span>
                <strong><?= e((string) count($assignments ?? [])) ?></strong>
                <small><?= $pendingAssignments > 0 ? e((string) $pendingAssignments) . ' to do' : 'Assignments clear' ?></small>
            </span>
        </a>
        <a class="hero-metric-tile <?= $pendingExams > 0 ? 'hero-metric-urgent' : '' ?>" href="/student/exams">
            <span class="metric-icon"><?= ui_icon('exams') ?></span>
            <span>
                <strong><?= e((string) count($exams ?? [])) ?></strong>
                <small><?= $pendingExams > 0 ? e((string) $pendingExams) . ' to do' : 'No urgent exam' ?></small>
            </span>
        </a>
    </div>
</section>

<section class="workspace-status-strip" aria-label="Learner workspace flow">
    <a class="status-step" href="/student/notes">
        <span class="metric-icon"><?= ui_icon('notes') ?></span>
        <span><b>Revise notes</b><small>Read teacher notes and continue personal notes by subject.</small></span>
    </a>
    <a class="status-step <?= $pendingAssignments > 0 ? 'is-urgent' : 'is-ready' ?>" href="/student/assignments">
        <span class="metric-icon"><?= ui_icon('assignments') ?></span>
        <span><b>Assignments</b><small><?= $pendingAssignments > 0 ? e((string) $pendingAssignments) . ' waiting for action.' : 'No urgent assignment right now.' ?></small></span>
    </a>
    <a class="status-step <?= $pendingExams > 0 ? 'is-urgent' : 'is-ready' ?>" href="/student/exams">
        <span class="metric-icon"><?= ui_icon('exams') ?></span>
        <span><b>Timed exams</b><small><?= $pendingExams > 0 ? e((string) $pendingExams) . ' open or scheduled.' : 'No urgent exam right now.' ?></small></span>
    </a>
</section>

<section class="panel-grid dashboard-panel-grid">
    <div class="panel dashboard-list-panel">
        <div class="panel-header">
            <h2>My Subjects</h2>
            <a href="/student/subjects">View all</a>
        </div>
        <div class="list-stack">
            <?php foreach ($visibleSubjects as $subject): ?>
                <a class="list-row learner-list-row" href="/student/subjects/<?= e((string) $subject['id']) ?>">
                    <span class="metric-icon"><?= ui_icon('classes') ?></span>
                    <span><?= e($subject['name']) ?></span>
                    <small>
                        <?= e($subject['code']) ?>
                        · <?= e((string) ($subject['chapter_count'] ?? 0)) ?> chapters
                        · <?= e((string) ($subject['note_count'] ?? 0)) ?> notes
                    </small>
                </a>
            <?php endforeach; ?>
            <?php if ($moreSubjects > 0): ?>
                <a class="list-row learner-list-row dashboard-view-more-row" href="/student/subjects">
                    <span>View more subjects</span>
                    <small><?= e((string) $moreSubjects) ?> more</small>
                </a>
            <?php endif; ?>
            <?php if (empty($subjectItems)): ?>
                <div class="empty-state">No subjects have been assigned to this learner yet.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel dashboard-list-panel">
        <div class="panel-header">
            <h2>Assignments</h2>
            <a href="/student/assignments">Open list</a>
        </div>
        <div class="list-stack">
            <?php foreach ($visibleAssignments as $assignment): ?>
                <?php $state = assignment_state($assignment); ?>
                <a class="list-row learner-list-row" href="/student/assignments/<?= e((string) $assignment['id']) ?>">
                    <span class="metric-icon"><?= ui_icon('assignments') ?></span>
                    <span>
                        <?= e($assignment['title']) ?>
                        <?php if ($state === 'scheduled'): ?>
                            <?= status_badge('scheduled') ?>
                        <?php elseif ($state === 'closed'): ?>
                            <?= status_badge('closed') ?>
                        <?php elseif (($assignment['answer_status'] ?? '') !== 'submitted'): ?>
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
                    </small>
                </a>
            <?php endforeach; ?>
            <?php if ($moreAssignments > 0): ?>
                <a class="list-row learner-list-row dashboard-view-more-row" href="/student/assignments">
                    <span>View more assignments</span>
                    <small><?= e((string) $moreAssignments) ?> more</small>
                </a>
            <?php endif; ?>
            <?php if (empty($assignmentItems)): ?>
                <div class="empty-state"><?= e($assignmentEmptyMessage) ?></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="panel-grid dashboard-panel-grid">
    <div class="panel dashboard-list-panel">
        <div class="panel-header">
            <h2>Recent Notes</h2>
            <a href="/student/notes">All notes</a>
        </div>
        <div class="list-stack">
            <?php foreach ($visibleNotes as $note): ?>
            <a class="list-row learner-list-row" href="/student/notes/<?= e((string) $note['id']) ?>">
                    <?php $isTeacherNote = ! empty($note['is_teacher_note']); ?>
                    <span class="metric-icon"><?= ui_icon('notes') ?></span>
                    <span>
                        <?= e($note['title']) ?>
                        <?php if ($isTeacherNote): ?>
                            <em class="status-badge inline">Teacher note</em>
                        <?php endif; ?>
                    </span>
                    <small>
                        <?= e($note['subject_name']) ?><?= $note['topic_title'] ? ' · ' . e($note['topic_title']) : '' ?>
                        · <?= $isTeacherNote ? e((string) ($note['completion_percent'] ?? 0)) . '% read' : 'personal note' ?>
                    </small>
                    <?php if ($isTeacherNote): ?>
                        <span class="learning-progress" aria-hidden="true"><span style="width: <?= e((string) max(0, min(100, (int) ($note['completion_percent'] ?? 0)))) ?>%"></span></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
            <?php if ($moreNotes > 0): ?>
                <a class="list-row learner-list-row dashboard-view-more-row" href="/student/notes">
                    <span>View more notes</span>
                    <small><?= e((string) $moreNotes) ?> more</small>
                </a>
            <?php endif; ?>
            <?php if (empty($noteItems)): ?>
                <a class="empty-state" href="/student/notes/create">No notes yet. Create the first note.</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel dashboard-list-panel">
        <div class="panel-header">
            <h2>Exams</h2>
            <a href="/student/exams">Exam room</a>
        </div>
        <div class="list-stack">
            <?php foreach ($visibleExams as $exam): ?>
                <a class="list-row learner-list-row" href="/student/exams/<?= e((string) $exam['id']) ?>">
                    <span class="metric-icon"><?= ui_icon('exams') ?></span>
                    <span>
                        <?= e($exam['title']) ?>
                        <?php if (($exam['availability_status'] ?? '') === 'open'): ?>
                            <?= status_badge('active', 'Started') ?>
                        <?php elseif (($exam['availability_status'] ?? '') === 'scheduled'): ?>
                            <?= status_badge('scheduled') ?>
                        <?php elseif (($exam['availability_status'] ?? '') === 'missed'): ?>
                            <?= status_badge('missed') ?>
                        <?php elseif (($exam['availability_status'] ?? '') === 'submitted'): ?>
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
            <?php if ($moreExams > 0): ?>
                <a class="list-row learner-list-row dashboard-view-more-row" href="/student/exams">
                    <span>View more exams</span>
                    <small><?= e((string) $moreExams) ?> more</small>
                </a>
            <?php endif; ?>
            <?php if (empty($examItems)): ?>
                <div class="empty-state"><?= e($examEmptyMessage) ?></div>
            <?php endif; ?>
        </div>
    </div>
</section>
