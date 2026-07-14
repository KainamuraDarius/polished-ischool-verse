<?php
$prompt = decode_json($answer['prompt'] ?? null);
$content = decode_json($answer['content'] ?? null);
$studentCanvas = decode_json($answer['canvas_state'] ?? null);
$teacherCanvas = $teacher_annotation ?? [];
$submissionAttachments = is_array($submission_attachments ?? null) ? $submission_attachments : ($attachments ?? []);
$hasSubmissionAttachments = ! empty($submissionAttachments);
?>

<section class="workspace-hero teacher-hero">
    <div>
        <span class="eyebrow"><?= e($answer['subject_name']) ?> · <?= e($answer['school_login_id']) ?></span>
        <h2><?= e($answer['assignment_title']) ?></h2>
        <p>Mark the learner response on a separate teacher layer, then release score and feedback.</p>
    </div>
    <div class="hero-actions">
        <span class="status-pill">Layer 3: Teacher marking</span>
        <a class="secondary-link" href="/teacher/assignments/<?= e((string) $answer['assignment_id']) ?>/submissions">Submissions</a>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success action-notice">
        <span class="notice-icon"><?= ui_icon('mark') ?></span>
        <span>
            <strong>Marking saved</strong>
            <small><?= e((string) $flash) ?></small>
        </span>
    </div>
<?php endif; ?>

<form class="marking-form" method="post" action="/teacher/answers/<?= e((string) $answer['id']) ?>/mark" data-workspace-dirty-guard data-dirty-text="Unsaved marking - save before leaving this page.">
    <?= csrf_field() ?>

    <div class="layer-strip" aria-label="Annotation layers">
        <div class="layer-pill">
            <span class="metric-icon"><?= ui_icon('assignments') ?></span>
            <span><b>Layer 1</b><small>Original question paper.</small></span>
        </div>
        <div class="layer-pill is-active">
            <span class="metric-icon"><?= ui_icon('edit') ?></span>
            <span><b>Layer 2</b><small>Learner typed answer, drawings, and evidence.</small></span>
        </div>
        <div class="layer-pill is-teacher">
            <span class="metric-icon"><?= ui_icon('mark') ?></span>
            <span><b>Layer 3</b><small>Your marking strokes, ticks, crosses, and circles.</small></span>
        </div>
        <div class="layer-pill">
            <span class="metric-icon"><?= ui_icon('notes') ?></span>
            <span><b>Layer 4</b><small>Comment and score released to the learner.</small></span>
        </div>
    </div>

    <div class="layer-controls" data-layer-controls aria-label="Layer visibility controls">
        <span class="layer-controls-label">View layers</span>
        <label data-layer-control-pill="original"><input type="checkbox" data-layer-toggle="original" checked> Original</label>
        <label data-layer-control-pill="student"><input type="checkbox" data-layer-toggle="student" checked> Student work</label>
        <label data-layer-control-pill="evidence"><input type="checkbox" data-layer-toggle="evidence" checked> Evidence</label>
        <label data-layer-control-pill="teacher"><input type="checkbox" data-layer-toggle="teacher" checked> Teacher marks</label>
        <label data-layer-control-pill="feedback"><input type="checkbox" data-layer-toggle="feedback" checked> Feedback panel</label>
    </div>

    <div class="teacher-marking-layout">
    <section class="workspace-card marking-card">
        <div class="workspace-head">
            <div>
                <span class="eyebrow">Learner work</span>
                <h2><?= e($answer['student_name']) ?></h2>
                <p>Use the marking tools directly on the page. The learner&apos;s original submission remains untouched underneath.</p>
            </div>
            <span class="status-badge"><?= e((string) $answer['max_score']) ?> marks</span>
        </div>

        <div class="annotation-workspace" data-annotation-workspace>
            <div class="annotation-frame-head">
                <span>
                    <strong>Teacher annotation layer</strong>
                    <small>Pick a marking tool and draw directly over the submitted work.</small>
                </span>
                <span class="todo-badge">Visible after saving</span>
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

            <div class="annotation-surface marking-surface <?= $hasSubmissionAttachments ? 'pdf-scroll-marking-surface' : '' ?>" <?= $hasSubmissionAttachments ? 'data-marking-scroll="true"' : '' ?>>
                <div class="paper-content">
                    <div class="layer-original">
                        <h3>Question</h3>
                        <p><?= e((string) ($prompt['text'] ?? '')) ?></p>
                    </div>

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

                    <?php if ($hasSubmissionAttachments): ?>
                        <div class="layer-evidence">
                            <h3>Submitted Evidence</h3>
                            <div class="attachment-grid paper-attachment-grid">
                                <?php foreach ($submissionAttachments as $attachment): ?>
                                    <?php $questionLabel = ! empty($attachment['question_sort_order']) ? 'Question ' . (string) $attachment['question_sort_order'] : 'Submitted file'; ?>
                                    <?= attachment_preview($attachment, ['context_label' => $questionLabel]) ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <canvas></canvas>
                <input type="hidden" name="teacher_annotation_json" value="<?= e(json_encode($teacherCanvas, JSON_THROW_ON_ERROR)) ?>">
            </div>
        </div>

        <?php if ($hasSubmissionAttachments): ?>
            <div class="evidence-access-panel">
                <div>
                    <strong>Submitted evidence shortcuts</strong>
                    <small>The PDF is markable in the paper above. These links open a clean copy in another tab.</small>
                </div>
                <div class="evidence-link-grid">
                    <?php foreach ($submissionAttachments as $attachment): ?>
                        <?php $questionLabel = ! empty($attachment['question_sort_order']) ? 'Question ' . (string) $attachment['question_sort_order'] : 'Submitted file'; ?>
                        <a class="evidence-link" href="/attachments/<?= e((string) $attachment['id']) ?>" target="_blank" rel="noopener">
                            <span><?= e($questionLabel) ?></span>
                            <small><?= e((string) $attachment['original_filename']) ?></small>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <section class="workspace-card form-panel marking-panel layer-feedback">
        <div class="workspace-head compact-head">
            <div>
                <span class="eyebrow">Release Feedback</span>
                <h2>Score and comment</h2>
            </div>
            <span class="status-pill">Visible to learner</span>
        </div>
        <div class="form-grid">
            <label class="field">
                <span>Score</span>
                <input name="score" type="number" min="0" max="<?= e((string) $answer['max_score']) ?>" step="0.5" value="<?= e((string) ($grade['score'] ?? '0')) ?>">
            </label>
            <label class="field">
                <span>Out of</span>
                <input value="<?= e((string) $answer['max_score']) ?>" disabled>
            </label>
        </div>
        <label class="field">
            <span>Feedback</span>
            <textarea name="comment" rows="4" placeholder="Write feedback for the learner."><?= e((string) ($grade['comment'] ?? '')) ?></textarea>
        </label>
        <div class="action-bar">
            <span class="attempt-action-note" data-save-reminder>Saving releases score, comments, and teacher annotations to the learner.</span>
            <button class="primary-button fit-button icon-button" type="submit" data-busy-label="Saving marking..." data-confirm-submit="Save and release this marking to the learner?"><?= ui_icon('mark') ?><span>Save Marking</span></button>
            <a class="secondary-link" href="/teacher/assignments/<?= e((string) $answer['assignment_id']) ?>/submissions">Back</a>
        </div>
    </section>
    </div>
</form>
