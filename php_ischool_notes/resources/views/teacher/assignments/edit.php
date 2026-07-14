<?php
$instructions = decode_json($assignment['instructions'] ?? null);
?>

<section class="workspace-hero teacher-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow"><?= e((string) ($assignment['class_name'] ?? 'Class stream')) ?> · <?= e($assignment['subject_name']) ?></span>
        <h2>Edit Assignment</h2>
        <p>Update the instructions, dates, status, and marking prompts for this class assignment.</p>
        <div class="hero-stat-line">
            <span><?= status_badge((string) $assignment['status']) ?></span>
            <span><strong><?= e(short_datetime($assignment['available_from'] ?? null)) ?></strong> opens</span>
            <span><strong><?= e(short_datetime($assignment['due_at'] ?? null)) ?></strong> due</span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong>A</strong><small>Edit</small></span>
        <a class="secondary-link icon-button" href="/teacher/assignments/<?= e((string) $assignment['id']) ?>/submissions"><?= ui_icon('mark') ?><span>Submissions</span></a>
        <a class="secondary-link icon-button" href="/teacher/assignments"><?= ui_icon('assignments') ?><span>Assignments</span></a>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success"><?= e((string) $flash) ?></div>
<?php endif; ?>
<?php if (! empty($error)): ?>
    <div class="notice error"><?= e((string) $error) ?></div>
<?php endif; ?>

<form class="workspace-card form-panel create-work-form elevated-form-card" method="post" action="/teacher/assignments/<?= e((string) $assignment['id']) ?>/edit">
    <?= csrf_field() ?>

    <div class="workflow-strip" aria-label="Assignment editing flow">
        <div class="workflow-step is-live">
            <strong>1</strong>
            <span><b>Review</b><small>Check the current class and subject scope.</small></span>
        </div>
        <div class="workflow-step">
            <strong>2</strong>
            <span><b>Questions</b><small>Edit existing numbers or add more prompts.</small></span>
        </div>
        <div class="workflow-step is-caution">
            <strong>3</strong>
            <span><b>Timing</b><small>Adjust opening and due time carefully.</small></span>
        </div>
        <div class="workflow-step is-ready">
            <strong>4</strong>
            <span><b>Release</b><small>Published work is visible to learners.</small></span>
        </div>
    </div>

    <div class="workspace-head">
        <div>
            <span class="eyebrow">Assignment Details</span>
            <h2><?= e((string) ($assignment['class_name'] ?? 'Current class')) ?></h2>
            <p>Submissions and teacher marks remain preserved while you update assignment setup.</p>
        </div>
        <span class="status-badge"><?= e($assignment['subject_name']) ?> (<?= e($assignment['subject_code']) ?>)</span>
    </div>

    <div class="form-grid">
        <label class="field">
            <span>Title</span>
            <input name="title" required value="<?= e((string) $assignment['title']) ?>">
        </label>

        <?= school_time_controls('available_from', 'Opens At', $assignment['available_from'] ?? null) ?>

        <?= school_time_controls('due_at', 'Due At', $assignment['due_at'] ?? null) ?>

        <label class="field">
            <span>Status</span>
            <select name="status">
                <?php foreach (['published' => 'Published', 'draft' => 'Draft', 'archived' => 'Archived'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= (string) $assignment['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>

    <label class="field">
        <span>Instructions</span>
        <textarea name="instructions" rows="3"><?= e((string) ($instructions['text'] ?? '')) ?></textarea>
    </label>

    <section class="question-builder">
        <div class="workspace-head compact-head">
            <div>
                <span class="eyebrow">Questions</span>
                <h2>Edit learner prompts</h2>
            </div>
        </div>

        <div class="assignment-question-list" data-assignment-question-list>
            <?php foreach (($questions ?? []) as $index => $question): ?>
                <?php $prompt = decode_json($question['prompt'] ?? null); ?>
                <div class="question-block" data-assignment-question-block>
                    <input type="hidden" name="question_id[]" value="<?= e((string) $question['id']) ?>">
                    <label class="field">
                        <span>Number <?= e((string) ($index + 1)) ?></span>
                        <textarea name="question_prompt[]" rows="5" required><?= e((string) ($prompt['text'] ?? '')) ?></textarea>
                    </label>
                    <label class="field">
                        <span>Marks</span>
                        <input name="question_max_score[]" type="number" min="1" step="0.5" value="<?= e((string) (float) $question['max_score']) ?>">
                    </label>
                </div>
            <?php endforeach; ?>
        </div>

        <button class="secondary-button fit-button icon-button" type="button" data-add-assignment-question><?= ui_icon('plus') ?><span>Add Number</span></button>
    </section>

    <div class="action-bar sticky-actions">
        <span class="attempt-action-note">Changes apply to the learner workspace without deleting submitted work.</span>
        <button class="primary-button fit-button icon-button" type="submit" data-busy-label="Saving assignment..."><?= ui_icon('mark') ?><span>Save Changes</span></button>
        <a class="secondary-link" href="/teacher/assignments">Cancel</a>
    </div>
</form>

<?php if (($assignment['status'] ?? '') !== 'archived'): ?>
    <section class="workspace-card danger-zone">
        <div class="workspace-head">
            <div>
                <span class="eyebrow">Safe Delete</span>
                <h2>Archive this assignment</h2>
            </div>
        </div>
        <p>Archiving removes it from learners while keeping submissions, marking, and audit history intact.</p>
        <form class="inline-form" method="post" action="/teacher/assignments/<?= e((string) $assignment['id']) ?>/archive">
            <?= csrf_field() ?>
            <button class="danger-button" type="submit" data-confirm-submit="Archive this assignment and hide it from learners?">Archive Assignment</button>
        </form>
    </section>
<?php endif; ?>
