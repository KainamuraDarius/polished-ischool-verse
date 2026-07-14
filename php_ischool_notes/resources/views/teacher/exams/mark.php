<?php
$totalMax = 0.0;
$totalScore = 0.0;

foreach (($answers ?? []) as $answer) {
    $totalMax += (float) ($answer['max_score'] ?? 0);
    $totalScore += (float) ($answer['grade']['score'] ?? 0);
}
?>

<section class="workspace-hero teacher-hero">
    <div>
        <span class="eyebrow"><?= e($exam['subject_name']) ?> · <?= e((string) ($exam['class_name'] ?? 'Class stream')) ?></span>
        <h2><?= e($exam['title']) ?></h2>
        <p>Mark this submitted exam attempt on-screen. Teacher marks are saved separately from learner work.</p>
    </div>
    <div class="hero-actions">
        <span class="status-pill"><?= e($student['login_id']) ?></span>
        <a class="secondary-link" href="/teacher/exams/<?= e((string) $exam['id']) ?>/attempts">Attempts</a>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success action-notice">
        <span class="notice-icon"><?= ui_icon('mark') ?></span>
        <span>
            <strong>Exam marking saved</strong>
            <small><?= e((string) $flash) ?></small>
        </span>
    </div>
<?php endif; ?>

<section class="summary-grid compact-summary">
    <div class="summary-card metric-card accent-blue">
        <span class="metric-icon"><?= ui_icon('users') ?></span>
        <span>Learner</span>
        <strong><?= e((string) $student['name']) ?></strong>
        <small><?= e((string) $student['login_id']) ?></small>
    </div>
    <div class="summary-card metric-card accent-green">
        <span class="metric-icon"><?= ui_icon('mark') ?></span>
        <span>Current Score</span>
        <strong><?= e((string) $totalScore) ?></strong>
        <small>Out of <?= e((string) $totalMax) ?></small>
    </div>
    <div class="summary-card metric-card accent-amber">
        <span class="metric-icon"><?= ui_icon('exams') ?></span>
        <span>Questions</span>
        <strong><?= e((string) count($answers ?? [])) ?></strong>
        <small>Submitted answers</small>
    </div>
    <div class="summary-card metric-card accent-red">
        <span class="metric-icon"><?= ui_icon('archive') ?></span>
        <span>Layer</span>
        <strong>Teacher</strong>
        <small>Does not overwrite learner work</small>
    </div>
</section>

<form class="marking-form" method="post" action="/teacher/exams/<?= e((string) $exam['id']) ?>/attempts/<?= e((string) $student['id']) ?>/mark" data-workspace-dirty-guard data-dirty-text="Unsaved exam marking - save before leaving this page.">
    <?= csrf_field() ?>

    <div class="layer-strip" aria-label="Exam marking layers">
        <div class="layer-pill">
            <span class="metric-icon"><?= ui_icon('exams') ?></span>
            <span><b>Layer 1</b><small>Original question paper.</small></span>
        </div>
        <div class="layer-pill is-active">
            <span class="metric-icon"><?= ui_icon('edit') ?></span>
            <span><b>Layer 2</b><small>Learner drawings, annotations, and evidence.</small></span>
        </div>
        <div class="layer-pill is-teacher">
            <span class="metric-icon"><?= ui_icon('mark') ?></span>
            <span><b>Layer 3</b><small>Teacher marks drawn on-screen.</small></span>
        </div>
        <div class="layer-pill">
            <span class="metric-icon"><?= ui_icon('notes') ?></span>
            <span><b>Layer 4</b><small>Question feedback and released score.</small></span>
        </div>
    </div>

    <div class="layer-controls" data-layer-controls aria-label="Layer visibility controls">
        <span class="layer-controls-label">View layers</span>
        <label data-layer-control-pill="original"><input type="checkbox" data-layer-toggle="original" checked> Original</label>
        <label data-layer-control-pill="student"><input type="checkbox" data-layer-toggle="student" checked> Student work</label>
        <label data-layer-control-pill="evidence"><input type="checkbox" data-layer-toggle="evidence" checked> Evidence</label>
        <label data-layer-control-pill="teacher"><input type="checkbox" data-layer-toggle="teacher" checked> Teacher marks</label>
        <label data-layer-control-pill="feedback"><input type="checkbox" data-layer-toggle="feedback" checked> Feedback fields</label>
    </div>

    <?php foreach (($answers ?? []) as $answer): ?>
        <?php
        $answerId = (int) $answer['id'];
        $prompt = decode_json($answer['prompt'] ?? null);
        $content = decode_json($answer['content'] ?? null);
        $studentCanvas = decode_json($answer['annotation_snapshot'] ?? null);
        $settings = decode_json($answer['settings'] ?? null);
        $questionType = (string) ($settings['question_type'] ?? 'structured');
        $options = is_array($settings['options'] ?? null) ? $settings['options'] : [];
        $correct = (string) ($settings['correct_option'] ?? '');
        $teacherCanvas = is_array($answer['teacher_annotation'] ?? null) ? $answer['teacher_annotation'] : [];
        $grade = is_array($answer['grade'] ?? null) ? $answer['grade'] : [];
        $hasAttachments = ! empty($answer['attachments']);
        ?>
        <section class="workspace-card marking-card exam-mark-card">
            <div class="workspace-head">
                <div>
                    <span class="eyebrow">Question <?= e((string) $answer['sort_order']) ?> · <?= e((string) $answer['max_score']) ?> marks</span>
                    <h2><?= e((string) ($prompt['text'] ?? 'Exam question')) ?></h2>
                </div>
                <span class="status-badge"><?= e(ucfirst($questionType)) ?></span>
            </div>

            <div class="annotation-workspace" data-annotation-workspace>
                <div class="annotation-frame-head">
                    <span>
                        <strong><?= $questionType === 'objective' ? 'Objective review layer' : 'Teacher annotation layer' ?></strong>
                        <small><?= $questionType === 'objective' ? 'Review the learner choice, then record score and feedback.' : 'Draw ticks, crosses, circles, highlights, and notes directly over this response.' ?></small>
                    </span>
                    <span class="todo-badge"><?= e((string) $answer['max_score']) ?> marks</span>
                </div>
                <div class="annotation-toolbar">
                    <button type="button" data-tool="pen">Pen</button>
                    <button type="button" data-tool="highlighter">Highlighter</button>
                    <button type="button" data-tool="eraser">Eraser</button>
                    <button type="button" data-tool="tick">Tick</button>
                    <button type="button" data-tool="cross">Cross</button>
                    <button type="button" data-tool="circle">Circle</button>
                    <button type="button" data-tool="text">Text</button>
                    <input type="color" data-color value="#dc2626" aria-label="Marking color">
                    <button type="button" data-action="undo">Undo</button>
                    <button type="button" data-action="redo">Redo</button>
                </div>

                <div class="annotation-surface marking-surface <?= $hasAttachments ? 'pdf-scroll-marking-surface' : '' ?>" <?= $hasAttachments ? 'data-marking-scroll="true"' : '' ?>>
                    <div class="paper-content">
                        <div class="layer-original">
                            <h3>Question</h3>
                            <p><?= e((string) ($prompt['text'] ?? '')) ?></p>
                        </div>

                        <?php if ($questionType === 'objective'): ?>
                            <div class="layer-student">
                                <h3>Objective Response</h3>
                                <div class="objective-review-grid">
                                    <?php foreach ($options as $label => $option): ?>
                                        <div class="objective-review-option <?= (string) ($content['choice'] ?? '') === (string) $label ? 'selected' : '' ?> <?= $correct === (string) $label ? 'correct' : '' ?>">
                                            <strong><?= e((string) $label) ?></strong>
                                            <span><?= e((string) $option) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <p class="answer-text">
                                    Learner chose: <?= e((string) ($content['choice'] ?? 'No answer')) ?>
                                    <?= $correct !== '' ? ' · Correct answer: ' . e($correct) : '' ?>
                                </p>
                            </div>
                        <?php else: ?>
                            <div class="layer-student">
                                <h3>Typed Answer</h3>
                                <p class="answer-text"><?= nl2br(e((string) ($content['text'] ?? ''))) ?></p>

                                <?php if (! empty($studentCanvas['items'])): ?>
                                    <h3>Learner Annotation Layer</h3>
                                    <div class="annotation-workspace embedded-preview" data-annotation-workspace data-readonly="true">
                                        <div class="annotation-surface learner-surface preview-surface">
                                            <canvas></canvas>
                                            <input type="hidden" value="<?= e(json_encode($studentCanvas, JSON_THROW_ON_ERROR)) ?>">
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if ($hasAttachments): ?>
                                <div class="layer-evidence">
                                    <h3>Attachments</h3>
                                    <div class="attachment-grid">
                                        <?php foreach ($answer['attachments'] as $attachment): ?>
                                            <?= attachment_preview($attachment, ['context_label' => 'Question ' . (string) $answer['sort_order']]) ?>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <canvas></canvas>
                    <input type="hidden" name="teacher_annotation_json[<?= e((string) $answerId) ?>]" value="<?= e(json_encode($teacherCanvas, JSON_THROW_ON_ERROR)) ?>">
                </div>
            </div>

            <?php if ($hasAttachments): ?>
                <div class="evidence-access-panel">
                    <div>
                        <strong>Submitted evidence shortcuts</strong>
                        <small>The PDF is markable in the paper above. These links open a clean copy in another tab.</small>
                    </div>
                    <div class="evidence-link-grid">
                        <?php foreach ($answer['attachments'] as $attachment): ?>
                            <a class="evidence-link" href="/attachments/<?= e((string) $attachment['id']) ?>" target="_blank" rel="noopener">
                                <span>Question <?= e((string) $answer['sort_order']) ?></span>
                                <small><?= e((string) $attachment['original_filename']) ?></small>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="form-grid marking-input-grid layer-feedback">
                <label class="field">
                    <span>Score</span>
                    <input name="score[<?= e((string) $answerId) ?>]" type="number" min="0" max="<?= e((string) $answer['max_score']) ?>" step="0.5" value="<?= e((string) ($grade['score'] ?? '0')) ?>">
                </label>
                <label class="field">
                    <span>Out of</span>
                    <input value="<?= e((string) $answer['max_score']) ?>" disabled>
                </label>
                <label class="field full-span">
                    <span>Feedback</span>
                    <textarea name="comment[<?= e((string) $answerId) ?>]" rows="3" placeholder="Feedback for this question."><?= e((string) ($grade['comment'] ?? '')) ?></textarea>
                </label>
            </div>
        </section>
    <?php endforeach; ?>

    <div class="action-bar sticky-actions">
        <span class="attempt-action-note" data-save-reminder>Saving releases this exam&apos;s marks, comments, and teacher annotation layers to the learner.</span>
        <button class="primary-button fit-button icon-button" type="submit" data-busy-label="Saving exam marking..." data-confirm-submit="Save and release this exam marking to the learner?"><?= ui_icon('mark') ?><span>Save Exam Marking</span></button>
        <a class="secondary-link" href="/teacher/exams/<?= e((string) $exam['id']) ?>/attempts">Back</a>
    </div>
</form>
