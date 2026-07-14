<?php
$instructions = decode_json($assignment['instructions'] ?? null);
$questionCount = count($questions ?? []);
$submittedCount = 0;

foreach (($questions ?? []) as $item) {
    if (($item['answer']['status'] ?? '') === 'submitted') {
        $submittedCount++;
    }
}

$isLocked = $questionCount > 0 && $submittedCount === $questionCount;
?>

<section class="workspace-hero learner-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow"><?= e($assignment['subject_name']) ?> · <?= e((string) ($assignment['class_name'] ?? 'All learners')) ?></span>
        <h2><?= e($assignment['title']) ?></h2>
        <?php if (! empty($instructions['text'])): ?>
            <p><?= e((string) $instructions['text']) ?></p>
        <?php endif; ?>
        <div class="hero-stat-line">
            <span><strong><?= e((string) $questionCount) ?></strong> questions</span>
            <span><strong><?= e((string) $submittedCount) ?></strong> submitted</span>
            <?php if (! empty($assignment['available_from'])): ?>
                <span><strong><?= e(short_datetime($assignment['available_from'])) ?></strong> opened</span>
            <?php endif; ?>
            <?php if (! empty($assignment['due_at'])): ?>
                <span><strong><?= e(short_datetime($assignment['due_at'])) ?></strong> due</span>
            <?php endif; ?>
            <span><?= $isLocked ? status_badge('locked', 'Locked') : status_badge('draft', 'Draft') ?></span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong><?= e((string) $submittedCount) ?></strong><small>Done</small></span>
        <a class="secondary-link icon-button" href="/student/assignments"><?= ui_icon('assignments') ?><span>Assignments</span></a>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success action-notice">
        <span class="notice-icon"><?= ui_icon('mark') ?></span>
        <span>
            <strong><?= $isLocked ? 'Submitted for teacher review' : 'Progress saved' ?></strong>
            <small><?= e((string) $flash) ?></small>
        </span>
    </div>
<?php endif; ?>
<?php if (! empty($error)): ?>
    <div class="notice error action-notice">
        <span class="notice-icon"><?= ui_icon('archive') ?></span>
        <span>
            <strong>Could not complete that action</strong>
            <small><?= e((string) $error) ?></small>
        </span>
    </div>
<?php endif; ?>

<section class="summary-grid compact-summary">
    <div class="summary-card metric-card accent-blue">
        <span class="metric-icon"><?= ui_icon('assignments') ?></span>
        <span>Questions</span>
        <strong><?= e((string) $questionCount) ?></strong>
        <small>Answer on screen</small>
    </div>
    <div class="summary-card metric-card accent-green">
        <span class="metric-icon"><?= ui_icon('mark') ?></span>
        <span>Submitted</span>
        <strong><?= e((string) $submittedCount) ?></strong>
        <small>Locked answers</small>
    </div>
    <div class="summary-card metric-card accent-amber">
        <span class="metric-icon"><?= ui_icon('upload') ?></span>
        <span>Evidence</span>
        <strong>Upload</strong>
        <small>Photos, PDFs, media</small>
    </div>
    <div class="summary-card metric-card accent-red">
        <span class="metric-icon"><?= ui_icon('edit') ?></span>
        <span>Status</span>
        <strong><?= $isLocked ? 'Locked' : 'Draft' ?></strong>
        <small><?= $isLocked ? 'Teacher can mark' : 'Save before submit' ?></small>
    </div>
</section>

<section class="workspace-status-strip" aria-label="Assignment answer flow">
    <div class="status-step <?= $isLocked ? 'is-ready' : '' ?>">
        <span class="metric-icon"><?= ui_icon('edit') ?></span>
        <span><b>Work on screen</b><small>Type your answer, draw diagrams, and annotate directly below each question.</small></span>
    </div>
    <div class="status-step">
        <span class="metric-icon"><?= ui_icon('upload') ?></span>
        <span><b>Add evidence</b><small>Attach photos, PDFs, videos, GIFs, or audio without downloading anything.</small></span>
    </div>
    <div class="status-step <?= $isLocked ? 'is-ready' : 'is-urgent' ?>">
        <span class="metric-icon"><?= ui_icon('archive') ?></span>
        <span><b><?= $isLocked ? 'Waiting for review' : 'Submit when ready' ?></b><small><?= $isLocked ? 'Your work is locked and ready for teacher marking.' : 'Save progress first, then submit to lock your answers.' ?></small></span>
    </div>
</section>

<form class="assignment-attempt-form" method="post" enctype="multipart/form-data" action="/student/assignments/<?= e((string) $assignment['id']) ?>/save" data-workspace-dirty-guard data-dirty-text="Unsaved changes - press Save Progress before leaving.">
    <?= csrf_field() ?>

    <?php foreach (($questions ?? []) as $question): ?>
        <?php
        $prompt = decode_json($question['prompt'] ?? null);
        $answer = $question['answer'] ?? [];
        $content = decode_json($answer['content'] ?? null);
        $canvas = decode_json($answer['canvas_state'] ?? null);
        $submitted = ($answer['status'] ?? '') === 'submitted';
        ?>
        <section class="workspace-card assignment-question-card elevated-form-card">
            <div class="workspace-head">
                <div>
                    <span class="eyebrow">Question <?= e((string) $question['sort_order']) ?> · <?= e((string) $question['max_score']) ?> marks</span>
                    <h2><?= e((string) ($prompt['text'] ?? 'Assignment question')) ?></h2>
                </div>
                <span class="status-pill"><?= $submitted ? 'Submitted and locked' : 'Draft' ?></span>
            </div>

            <div class="answer-workspace-grid">
                <label class="field answer-compose">
                    <span>Typed answer</span>
                    <textarea name="answer_text[<?= e((string) $question['id']) ?>]" rows="9" placeholder="Type your answer here. You can also draw or attach supporting evidence below." <?= $submitted ? 'readonly' : '' ?>><?= e((string) ($content['text'] ?? '')) ?></textarea>
                </label>

                <aside class="answer-side-panel">
                    <strong>Before submitting</strong>
                    <small>Check that your typed answer, drawing, and uploads are complete. Submitted work cannot be edited.</small>
                    <?php if ($submitted): ?>
                        <span class="status-badge">Locked</span>
                    <?php else: ?>
                        <span class="todo-badge">Editable draft</span>
                    <?php endif; ?>
                </aside>
            </div>

            <div class="annotation-workspace" data-annotation-workspace <?= $submitted ? 'data-readonly="true"' : '' ?>>
                <div class="annotation-frame-head">
                    <span>
                        <strong>Learner annotation layer</strong>
                        <small>Use this area for drawings, working, diagrams, highlighting, or labels.</small>
                    </span>
                    <span class="<?= $submitted ? 'status-badge' : 'todo-badge' ?>"><?= $submitted ? 'Locked' : 'Editable' ?></span>
                </div>
                <div class="annotation-toolbar">
                    <button type="button" data-tool="pen">Pen</button>
                    <button type="button" data-tool="pencil">Pencil</button>
                    <button type="button" data-tool="highlighter">Highlighter</button>
                    <button type="button" data-tool="eraser">Eraser</button>
                    <button type="button" data-tool="circle">Circle</button>
                    <button type="button" data-tool="text">Text</button>
                    <input type="color" data-color value="#38bdf8" aria-label="Annotation color">
                    <button type="button" data-action="undo">Undo</button>
                    <button type="button" data-action="redo">Redo</button>
                </div>
                <div class="annotation-surface learner-surface">
                    <canvas></canvas>
                    <input type="hidden" name="annotation_json[<?= e((string) $question['id']) ?>]" value="<?= e(json_encode($canvas, JSON_THROW_ON_ERROR)) ?>">
                </div>
            </div>

            <div class="upload-row">
                <label class="field">
                    <span>Add photos, PDFs, videos, or audio files</span>
                    <span class="upload-drop">
                        <?= ui_icon('upload') ?>
                        <strong>Add files</strong>
                        <small>Photos, PDFs, videos, GIFs, and audio are supported.</small>
                        <input name="attachments_<?= e((string) $question['id']) ?>[]" type="file" multiple data-file-list-target="#assignment-files-<?= e((string) $question['id']) ?>" <?= $submitted ? 'disabled' : '' ?>>
                    </span>
                </label>
                <div class="selected-file-list" id="assignment-files-<?= e((string) $question['id']) ?>"></div>
            </div>

            <?php if (! empty($question['attachments'])): ?>
                <div class="attachment-grid">
                    <?php foreach ($question['attachments'] as $attachment): ?>
                        <?= attachment_preview($attachment) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (! empty($question['grade'])): ?>
                <div class="feedback-box">
                    <strong>Teacher Feedback</strong>
                    <span><?= e((string) $question['grade']['score']) ?> / <?= e((string) $question['grade']['max_score']) ?></span>
                    <?php if (! empty($question['grade']['comment'])): ?>
                        <p><?= nl2br(e((string) $question['grade']['comment'])) ?></p>
                    <?php endif; ?>
                    <div class="annotation-workspace" data-annotation-workspace data-readonly="true">
                        <div class="annotation-frame-head">
                            <span>
                                <strong>Teacher marking layer</strong>
                                <small>These marks were added by your teacher without changing your work.</small>
                            </span>
                            <?= status_badge('marked') ?>
                        </div>
                        <div class="annotation-surface teacher-feedback-surface">
                            <canvas></canvas>
                            <input type="hidden" value="<?= e(json_encode($question['teacher_annotation'], JSON_THROW_ON_ERROR)) ?>">
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>

    <?php $firstSubmitted = ! empty($questions) && (($questions[0]['answer']['status'] ?? '') === 'submitted'); ?>
    <?php if (! $firstSubmitted): ?>
        <div class="action-bar sticky-actions">
            <span class="attempt-action-note" data-save-reminder>Submit only when every question is ready. Submitted answers are locked for teacher review.</span>
            <button class="primary-button fit-button icon-button" type="submit" data-busy-label="Saving progress..."><?= ui_icon('mark') ?><span>Save Progress</span></button>
            <button class="secondary-button fit-button icon-button" formaction="/student/assignments/<?= e((string) $assignment['id']) ?>/submit" type="submit" data-busy-label="Submitting for teacher review..." data-confirm-submit="Submit this assignment now? You will not be able to edit it after submission."><?= ui_icon('archive') ?><span>Submit for Review</span></button>
        </div>
    <?php endif; ?>
</form>
