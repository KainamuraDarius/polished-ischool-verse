<?php
$teacherName = (string) ($user['name'] ?? 'Teacher');
$letters = preg_replace('/[^A-Za-z]/', '', $teacherName) ?: 'TR';
$initials = strtoupper(substr($letters, 0, 2));
$toMark = count($marking_queue ?? []);
$workspaceCount = count($subjects ?? []);
$assignmentCount = count($assignments ?? []);
$examCount = count($exams ?? []);
$learnerTotal = 0;
$noteTotal = 0;
$activeExamCount = 0;
$upcomingExamCount = 0;
$draftWork = 0;
$recentSubmitted = 0;
$examSubmittedTotal = 0;

foreach (($subjects ?? []) as $subject) {
    $learnerTotal += (int) ($subject['learner_count'] ?? 0);
    $noteTotal += (int) ($subject['note_count'] ?? 0);
}

foreach (($assignments ?? []) as $assignment) {
    if (($assignment['status'] ?? '') === 'draft') {
        $draftWork++;
    }
    $recentSubmitted += (int) ($assignment['submitted_count'] ?? 0);
}

foreach (($exams ?? []) as $exam) {
    $submitted = (int) ($exam['submitted_count'] ?? 0);
    $examSubmittedTotal += $submitted;
    $state = $submitted > 0 ? 'submitted' : exam_state($exam);
    if ($state === 'active') {
        $activeExamCount++;
    } elseif ($state === 'scheduled') {
        $upcomingExamCount++;
    }
    if (($exam['status'] ?? '') === 'draft') {
        $draftWork++;
    }
}

$markingHref = $examSubmittedTotal > 0 ? '/teacher/exams' : '/teacher/assignments';

?>

<section class="workspace-hero teacher-hero dashboard-welcome premium-hero dashboard-hero-card">
    <div class="dashboard-hero-top">
        <div class="hero-copy dashboard-primary-copy">
            <h1>Welcome, <?= e($teacherName) ?></h1>
            <p><?= e((string) $workspaceCount) ?> assigned workspaces, <?= e((string) $learnerTotal) ?> visible learners, and <?= e((string) $noteTotal) ?> class notes in your teaching workspace.</p>
        </div>
        <div class="dashboard-user-line">
            <span class="user-avatar"><?= e($initials) ?></span>
            <span>
                <strong><?= e($teacherName) ?></strong>
                <small>Teacher · <?= e((string) ($user['login_id'] ?? '')) ?></small>
            </span>
        </div>
    </div>

    <div class="dashboard-hero-body dashboard-hero-actions-row">
        <div class="hero-actions dashboard-action-cluster">
            <a class="primary-link icon-button" href="/teacher/assignments/create"><?= ui_icon('plus') ?><span>New Assignment</span></a>
            <a class="secondary-link icon-button" href="/teacher/notes/create"><?= ui_icon('notes') ?><span>Create Note</span></a>
            <a class="secondary-link icon-button" href="/teacher/exams/create"><?= ui_icon('exams') ?><span>New Exam</span></a>
        </div>
    </div>

    <div class="dashboard-hero-metrics">
        <a class="hero-metric-tile" href="/teacher/classes">
            <span class="metric-icon"><?= ui_icon('classes') ?></span>
            <span>
                <strong><?= e((string) $workspaceCount) ?></strong>
                <small>Class workspaces</small>
            </span>
        </a>
        <a class="hero-metric-tile" href="/teacher/assignments">
            <span class="metric-icon"><?= ui_icon('assignments') ?></span>
            <span>
                <strong><?= e((string) $assignmentCount) ?></strong>
                <small>Assignments</small>
            </span>
        </a>
        <a class="hero-metric-tile" href="/teacher/exams">
            <span class="metric-icon"><?= ui_icon('exams') ?></span>
            <span>
                <strong><?= e((string) $examCount) ?></strong>
                <small><?= e((string) $activeExamCount) ?> active · <?= e((string) $upcomingExamCount) ?> upcoming</small>
            </span>
        </a>
        <div class="hero-metric-tile <?= $toMark > 0 ? 'hero-metric-urgent' : '' ?>">
            <span class="metric-icon"><?= ui_icon('mark') ?></span>
            <span>
                <strong><?= e((string) $toMark) ?></strong>
                <small><?= $toMark > 0 ? 'Submissions to mark' : 'Marking queue clear' ?></small>
            </span>
        </div>
    </div>
</section>

<section class="workspace-status-strip" aria-label="Teacher workflow">
    <a class="status-step" href="/teacher/classes">
        <span class="metric-icon"><?= ui_icon('classes') ?></span>
        <span><b>Choose workspace</b><small>Open the subject stream before creating class work.</small></span>
    </a>
    <a class="status-step <?= $draftWork > 0 ? 'is-urgent' : 'is-ready' ?>" href="/teacher/assignments">
        <span class="metric-icon"><?= ui_icon('assignments') ?></span>
        <span><b>Publish work</b><small><?= $draftWork > 0 ? e((string) $draftWork) . ' drafts need finishing.' : 'Published work is under control.' ?></small></span>
    </a>
    <a class="status-step <?= $toMark > 0 ? 'is-urgent' : 'is-ready' ?>" href="<?= e($markingHref) ?>">
        <span class="metric-icon"><?= ui_icon('mark') ?></span>
        <span><b>Mark online</b><small><?= $toMark > 0 ? e((string) $toMark) . ' submissions are waiting.' : 'No submission is waiting right now.' ?></small></span>
    </a>
</section>

<section class="panel priority-panel">
    <div class="panel-header">
        <h2>Today&apos;s Priorities</h2>
        <a href="/teacher/assignments">Review all</a>
    </div>
    <div class="priority-grid">
        <a class="priority-card <?= $toMark > 0 ? 'priority-urgent' : '' ?>" href="<?= $toMark > 0 ? e($markingHref) : '/teacher/classes' ?>">
            <span><?= ui_icon('mark') ?></span>
            <strong><?= e((string) $toMark) ?> submissions to mark</strong>
            <small><?= $examSubmittedTotal > 0 ? e((string) $examSubmittedTotal) . ' exam attempts are waiting.' : ($toMark > 0 ? 'Start with the oldest submitted work.' : 'No learner work is waiting right now.') ?></small>
        </a>
        <a class="priority-card <?= $activeExamCount > 0 ? 'priority-active' : '' ?>" href="/teacher/exams">
            <span><?= ui_icon('exams') ?></span>
            <strong><?= e((string) $activeExamCount) ?> active exams</strong>
            <small><?= e((string) $upcomingExamCount) ?> upcoming timed assessments</small>
        </a>
        <a class="priority-card" href="/teacher/assignments">
            <span><?= ui_icon('assignments') ?></span>
            <strong><?= e((string) $recentSubmitted) ?> recent submissions</strong>
            <small>Open assignments and release feedback quickly.</small>
        </a>
        <a class="priority-card" href="/teacher/exams">
            <span><?= ui_icon('edit') ?></span>
            <strong><?= e((string) $draftWork) ?> drafts</strong>
            <small>Finish draft assignments or exams before publishing.</small>
        </a>
    </div>
</section>

<section class="panel-grid">
    <div class="panel">
        <div class="panel-header">
            <h2>Subject Workspace Preview</h2>
            <a href="/teacher/classes">View all</a>
        </div>
        <div class="workspace-card-list">
            <?php foreach (array_slice(($subjects ?? []), 0, 4) as $subject): ?>
                <a class="workspace-preview" href="/teacher/classes/<?= e((string) $subject['id']) ?>">
                    <span class="metric-icon"><?= ui_icon('classes') ?></span>
                    <span>
                        <strong><?= e($subject['name']) ?></strong>
                        <small><?= e((string) ($subject['subject_name'] ?? 'Subject')) ?> · <?= e((string) ($subject['code'] ?? '')) ?></small>
                    </span>
                    <span class="workspace-preview-metrics">
                        <small><?= e((string) ($subject['learner_count'] ?? 0)) ?> learners</small>
                        <small><?= e((string) ($subject['note_count'] ?? 0)) ?> notes</small>
                        <small><?= e((string) ($subject['assignment_count'] ?? 0)) ?> assignments</small>
                        <small><?= e((string) ($subject['exam_count'] ?? 0)) ?> exams</small>
                    </span>
                    <span class="card-action">Open workspace</span>
                </a>
            <?php endforeach; ?>
            <?php if (empty($subjects)): ?>
                <a class="empty-state" href="/teacher/classes">No assigned subject workspaces are available yet.</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h2>Assignments Preview</h2>
            <a href="/teacher/assignments/create">Create</a>
        </div>
        <div class="list-stack">
            <?php foreach (($assignments ?? []) as $assignment): ?>
                <?php
                $submitted = (int) ($assignment['submitted_count'] ?? 0);
                $learners = (int) ($assignment['learner_count'] ?? 0);
                $pending = max(0, $learners - $submitted);
                ?>
                <div class="list-row assignment-row management-row">
                    <a class="row-main" href="/teacher/assignments/<?= e((string) $assignment['id']) ?>/submissions">
                        <span>
                            <?= e($assignment['title']) ?>
                            <?= status_badge((string) $assignment['status']) ?>
                        </span>
                        <small><?= e((string) ($assignment['class_name'] ?? 'Class stream')) ?> · <?= e($assignment['subject_name']) ?> · due <?= e(short_datetime($assignment['due_at'] ?? null)) ?></small>
                    </a>
                    <div class="row-actions">
                        <span class="mini-stat"><?= e((string) $submitted) ?> submitted</span>
                        <span class="mini-stat"><?= e((string) $pending) ?> pending</span>
                        <?php if ($submitted > 0): ?>
                            <a class="primary-link compact-link" href="/teacher/assignments/<?= e((string) $assignment['id']) ?>/submissions">Mark now</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($assignments)): ?>
                <a class="empty-state" href="/teacher/assignments/create">No assignments created yet. Create your first assignment.</a>
            <?php endif; ?>
        </div>
    </div>
</section>
