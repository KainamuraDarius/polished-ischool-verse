<?php
$totalLearners = 0;
$totalAssignments = 0;
$totalExams = 0;
$seniorLevels = [];

foreach (($classes ?? []) as $class) {
    $totalLearners += (int) ($class['learner_count'] ?? 0);
    $totalAssignments += (int) ($class['assignment_count'] ?? 0);
    $totalExams += (int) ($class['exam_count'] ?? 0);
    $seniorLevels[(int) ($class['senior_level'] ?? 0)] = senior_level_label($class['senior_level'] ?? 0);
}

ksort($seniorLevels);
?>

<section class="workspace-hero teacher-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow">Your assigned subject workspaces</span>
        <h2>My Classes</h2>
        <p>Open the exact Senior class, stream, and subject combinations assigned to you by the school administration.</p>
        <div class="hero-stat-line">
            <span><strong><?= e((string) count($classes ?? [])) ?></strong> workspaces</span>
            <span><strong><?= e((string) $totalLearners) ?></strong> learners</span>
            <span><strong><?= e((string) count($seniorLevels)) ?></strong> senior levels</span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong><?= e((string) count($classes ?? [])) ?></strong><small>Classes</small></span>
        <a class="secondary-link icon-button" href="/teacher/assignments/create"><?= ui_icon('assignments') ?><span>New Assignment</span></a>
        <a class="primary-link icon-button" href="/teacher/notes/create"><?= ui_icon('notes') ?><span>Create Guided Note</span></a>
    </div>
</section>

<section class="summary-grid compact-summary">
    <div class="summary-card metric-card accent-blue">
        <span class="metric-icon"><?= ui_icon('classes') ?></span>
        <span>Workspaces</span>
        <strong><?= e((string) count($classes ?? [])) ?></strong>
        <small>Assigned subjects/classes</small>
    </div>
    <div class="summary-card metric-card accent-green">
        <span class="metric-icon"><?= ui_icon('users') ?></span>
        <span>Learners</span>
        <strong><?= e((string) $totalLearners) ?></strong>
        <small>Visible in this module</small>
    </div>
    <div class="summary-card metric-card accent-amber">
        <span class="metric-icon"><?= ui_icon('assignments') ?></span>
        <span>Assignments</span>
        <strong><?= e((string) $totalAssignments) ?></strong>
        <small>Created by you</small>
    </div>
    <div class="summary-card metric-card accent-red">
        <span class="metric-icon"><?= ui_icon('exams') ?></span>
        <span>Exams</span>
        <strong><?= e((string) $totalExams) ?></strong>
        <small>Timed assessments</small>
    </div>
</section>

<section class="panel filter-panel teacher-filter-panel">
    <div class="panel-header">
        <h2>Find a Workspace</h2>
        <span class="filter-result-count" data-class-result-count><?= e((string) count($classes ?? [])) ?> shown</span>
    </div>
    <div class="filter-grid">
        <label class="field">
            <span><?= ui_icon('search') ?> Search</span>
            <input data-class-search type="search" autocomplete="off" placeholder="Search Senior Two, East, Biology, BIO...">
        </label>
        <label class="field">
            <span><?= ui_icon('filter') ?> Senior Level</span>
            <select data-class-level-filter>
                <option value="">All Senior levels</option>
                <?php foreach ($seniorLevels as $level => $label): ?>
                    <?php if ($level > 0): ?>
                        <option value="<?= e((string) $level) ?>"><?= e($label) ?></option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="secondary-button fit-button class-filter-reset" type="button" data-class-filter-reset>Reset Filters</button>
    </div>
</section>

<section class="subject-grid" data-class-grid>
    <?php foreach (($classes ?? []) as $class): ?>
        <?php
        $searchText = strtolower(trim(implode(' ', [
            $class['display_name'] ?? '',
            $class['name'] ?? '',
            $class['code'] ?? '',
            $class['department'] ?? '',
            senior_level_label($class['senior_level'] ?? 0),
            $class['stream'] ?? '',
        ])));
        $lastActivity = (string) ($class['last_activity_at'] ?? '');
        $hasActivity = $lastActivity !== '' && ! str_starts_with($lastActivity, '1970-');
        ?>
        <a
            class="subject-card workspace-card-tile elevated-workspace-card"
            href="/teacher/classes/<?= e((string) $class['id']) ?>"
            data-class-card
            data-level="<?= e((string) ($class['senior_level'] ?? '')) ?>"
            data-search="<?= e($searchText) ?>"
        >
            <span class="subject-card-top">
                <span class="metric-icon"><?= ui_icon('classes') ?></span>
                <small><?= e($class['department'] ?: 'Learning area') ?></small>
            </span>
            <span class="workspace-card-kicker"><?= e(senior_level_label($class['senior_level'])) ?> · <?= e((string) ($class['stream'] ?? 'Stream')) ?></span>
            <strong><?= e($class['display_name']) ?></strong>
            <small><?= e($class['name']) ?> · <?= e($class['code']) ?></small>
            <div class="subject-metrics">
                <span><?= e((string) ($class['learner_count'] ?? 0)) ?> learners</span>
                <span><?= e((string) ($class['chapter_count'] ?? 0)) ?> chapters</span>
                <span><?= e((string) ($class['note_count'] ?? 0)) ?> notes</span>
                <span><?= e((string) ($class['assignment_count'] ?? 0)) ?> assignments</span>
                <span><?= e((string) ($class['exam_count'] ?? 0)) ?> exams</span>
            </div>
            <small class="last-activity"><?= $hasActivity ? 'Last activity ' . e(short_datetime($lastActivity)) : 'No recent activity yet' ?></small>
            <span class="card-action">Open workspace</span>
        </a>
    <?php endforeach; ?>

    <?php if (empty($classes)): ?>
        <a class="empty-state wide-empty" href="/teacher/dashboard">No assigned classes or subjects are available yet. Once administration assigns your class streams, they will appear here.</a>
    <?php endif; ?>
</section>

<div class="empty-state wide-empty is-hidden" data-class-empty>No workspace matches your search.</div>
