<?php
$instructions = decode_json($exam['instructions'] ?? null);
$readonly = (bool) $submitted;
$questionCount = count($questions ?? []);
$sectionACount = 0;
$sectionBCount = 0;

foreach (($questions ?? []) as $question) {
    $settings = is_array($question['settings_data'] ?? null) ? $question['settings_data'] : decode_json($question['settings'] ?? null);
    if (($settings['question_type'] ?? 'structured') === 'objective') {
        $sectionACount++;
    } else {
        $sectionBCount++;
    }
}
?>

<section class="exam-hero learner-exam-hero premium-hero">
    <div>
        <span class="eyebrow"><?= e($exam['subject_name']) ?></span>
        <h2><?= e($exam['title']) ?></h2>
        <?php if (! empty($instructions['text'])): ?>
            <p><?= e((string) $instructions['text']) ?></p>
        <?php endif; ?>
        <div class="hero-stat-line">
            <span><strong><?= e((string) $questionCount) ?></strong> questions</span>
            <span><strong><?= e((string) $sectionACount) ?></strong> objective</span>
            <span><strong><?= e((string) $sectionBCount) ?></strong> structured</span>
        </div>
    </div>
    <div class="exam-status">
        <span class="exam-timer" data-exam-timer><?= $readonly ? 'Submitted' : '--:--' ?></span>
        <?= $readonly ? status_badge('locked', 'Locked') : status_badge('active', 'In progress') ?>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success action-notice">
        <span class="notice-icon"><?= ui_icon('mark') ?></span>
        <span>
            <strong><?= $readonly ? 'Submitted for teacher review' : 'Progress saved' ?></strong>
            <small><?= e((string) $flash) ?></small>
        </span>
    </div>
<?php endif; ?>

<section class="summary-grid compact-summary">
    <div class="summary-card metric-card accent-blue">
        <span class="metric-icon"><?= ui_icon('exams') ?></span>
        <span>Questions</span>
        <strong><?= e((string) $questionCount) ?></strong>
        <small><?= e((string) $sectionACount) ?> objective · <?= e((string) $sectionBCount) ?> structured</small>
    </div>
    <div class="summary-card metric-card accent-green">
        <span class="metric-icon"><?= ui_icon('mark') ?></span>
        <span>Autosave</span>
        <strong>On</strong>
        <small>Every 15 seconds</small>
    </div>
    <div class="summary-card metric-card accent-amber">
        <span class="metric-icon"><?= ui_icon('exams') ?></span>
        <span>Duration</span>
        <strong><?= e((string) $exam['duration_minutes']) ?></strong>
        <small>Minutes</small>
    </div>
    <div class="summary-card metric-card accent-red">
        <span class="metric-icon"><?= ui_icon('archive') ?></span>
        <span>Status</span>
        <strong><?= $readonly ? 'Locked' : 'Live' ?></strong>
        <small><?= $readonly ? 'Submitted attempt' : 'Timer controls submit' ?></small>
    </div>
</section>

<section class="workspace-status-strip" aria-label="Exam attempt flow">
    <div class="status-step <?= $readonly ? 'is-ready' : 'is-urgent' ?>">
        <span class="metric-icon"><?= ui_icon('exams') ?></span>
        <span><b><?= $readonly ? 'Attempt submitted' : 'Timer is running' ?></b><small><?= $readonly ? 'Your exam is locked for teacher review.' : 'Stay on this page until you submit or time ends.' ?></small></span>
    </div>
    <div class="status-step">
        <span class="metric-icon"><?= ui_icon('mark') ?></span>
        <span><b>Autosave active</b><small>Typed answers and annotations are saved while the exam remains open.</small></span>
    </div>
    <div class="status-step">
        <span class="metric-icon"><?= ui_icon('upload') ?></span>
        <span><b>Evidence allowed</b><small>Structured answers can include drawings, photos, PDFs, videos, and audio.</small></span>
    </div>
</section>

<form
    method="post"
    enctype="multipart/form-data"
    action="/student/exams/<?= e((string) $exam['id']) ?>/save"
    data-exam-workspace
    data-autosave-url="/student/exams/<?= e((string) $exam['id']) ?>/autosave"
    data-submit-url="/student/exams/<?= e((string) $exam['id']) ?>/submit"
    data-remaining-seconds="<?= e((string) $remaining_seconds) ?>"
    data-submitted="<?= $readonly ? 'true' : 'false' ?>"
>
    <?= csrf_field() ?>

    <?php if (! $readonly): ?>
        <div class="exam-action-bar">
            <button class="primary-button fit-button icon-button" type="button" data-exam-fullscreen><?= ui_icon('exams') ?><span>Enter Fullscreen</span></button>
            <span data-exam-save-status>Autosave ready</span>
        </div>
    <?php endif; ?>

    <?php $currentSection = ''; ?>
    <?php foreach (($questions ?? []) as $question): ?>
        <?php
        $prompt = decode_json($question['prompt'] ?? null);
        $answer = $question['answer'] ?? [];
        $content = decode_json($answer['content'] ?? null);
        $canvas = decode_json($answer['annotation_snapshot'] ?? null);
        $settings = is_array($question['settings_data'] ?? null) ? $question['settings_data'] : decode_json($question['settings'] ?? null);
        $questionType = (string) ($settings['question_type'] ?? 'structured');
        $section = (string) ($settings['section'] ?? ($questionType === 'objective' ? 'section_a' : 'section_b'));
        $sectionLabel = (string) ($settings['section_label'] ?? ($section === 'section_a' ? 'Section A' : 'Section B'));
        $options = is_array($settings['options'] ?? null) ? $settings['options'] : [];
        $selectedChoice = (string) ($content['choice'] ?? '');
        $teacherAnnotation = is_array($question['teacher_annotation'] ?? null) ? $question['teacher_annotation'] : [];
        ?>
        <?php if ($section !== $currentSection): ?>
            <?php $currentSection = $section; ?>
            <section class="exam-section-heading">
                <span class="eyebrow"><?= e($sectionLabel) ?></span>
                <h2><?= $section === 'section_a' ? 'Objective Questions' : 'Structured Questions' ?></h2>
            </section>
        <?php endif; ?>

        <section class="workspace-card exam-question-card elevated-form-card">
            <div class="workspace-head">
                <div>
                    <span class="eyebrow"><?= e($sectionLabel) ?> · Question <?= e((string) $question['sort_order']) ?> · <?= e((string) $question['max_score']) ?> marks</span>
                    <h2><?= e((string) ($prompt['text'] ?? 'Exam question')) ?></h2>
                </div>
            </div>

            <?php if ($questionType === 'objective'): ?>
                <div class="objective-options">
                    <?php foreach ($options as $label => $option): ?>
                        <label class="objective-option">
                            <input
                                type="radio"
                                name="objective_choice[<?= e((string) $question['id']) ?>]"
                                value="<?= e((string) $label) ?>"
                                <?= $selectedChoice === (string) $label ? 'checked' : '' ?>
                                <?= $readonly ? 'disabled' : '' ?>
                            >
                            <span><?= e((string) $label) ?></span>
                            <strong><?= e((string) $option) ?></strong>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <label class="field answer-compose">
                    <span>Typed answer</span>
                    <textarea name="answer_text[<?= e((string) $question['id']) ?>]" rows="9" placeholder="Type your exam answer here. Your work autosaves while time remains." <?= $readonly ? 'readonly' : '' ?>><?= e((string) ($content['text'] ?? '')) ?></textarea>
                </label>

                <div class="annotation-workspace" data-annotation-workspace <?= $readonly ? 'data-readonly="true"' : '' ?>>
                    <div class="annotation-frame-head">
                        <span>
                            <strong>Learner structured-work layer</strong>
                            <small>Use this area for working, diagrams, labels, and annotations.</small>
                        </span>
                        <span class="<?= $readonly ? 'status-badge' : 'todo-badge' ?>"><?= $readonly ? 'Locked' : 'Autosaving' ?></span>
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
                            <small>Attach evidence for this exam answer.</small>
                            <input name="attachments_<?= e((string) $question['id']) ?>[]" type="file" multiple data-file-list-target="#exam-files-<?= e((string) $question['id']) ?>" <?= $readonly ? 'disabled' : '' ?>>
                        </span>
                    </label>
                    <div class="selected-file-list" id="exam-files-<?= e((string) $question['id']) ?>"></div>
                </div>

                <?php if (! empty($question['attachments'])): ?>
                    <div class="attachment-grid">
                        <?php foreach ($question['attachments'] as $attachment): ?>
                            <?= attachment_preview($attachment) ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (! empty($question['grade'])): ?>
                <div class="feedback-box">
                    <strong>Teacher Feedback</strong>
                    <span><?= e((string) $question['grade']['score']) ?> / <?= e((string) $question['grade']['max_score']) ?></span>
                    <?php if (! empty($question['grade']['comment'])): ?>
                        <p><?= nl2br(e((string) $question['grade']['comment'])) ?></p>
                    <?php endif; ?>
                    <?php if (! empty($teacherAnnotation['items'])): ?>
                        <div class="annotation-workspace" data-annotation-workspace data-readonly="true">
                            <div class="annotation-frame-head">
                                <span>
                                    <strong>Teacher marking layer</strong>
                                    <small>These marks were released by your teacher without changing your attempt.</small>
                                </span>
                                <?= status_badge('marked') ?>
                            </div>
                            <div class="annotation-surface teacher-feedback-surface">
                                <canvas></canvas>
                                <input type="hidden" value="<?= e(json_encode($teacherAnnotation, JSON_THROW_ON_ERROR)) ?>">
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>

    <?php if (! $readonly): ?>
        <div class="action-bar sticky-actions">
            <span class="attempt-action-note">The exam auto-submits when time ends. Manual submission locks your attempt immediately.</span>
            <button class="primary-button fit-button icon-button" type="submit" data-busy-label="Saving exam progress..."><?= ui_icon('mark') ?><span>Save Progress</span></button>
            <button class="secondary-button fit-button icon-button" formaction="/student/exams/<?= e((string) $exam['id']) ?>/submit" type="submit" data-busy-label="Submitting for teacher review..." data-confirm-submit="Submit this exam now? Your answers will be locked."><?= ui_icon('archive') ?><span>Submit for Review</span></button>
        </div>
    <?php endif; ?>
</form>
