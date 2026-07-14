<?php
$instructions = decode_json($exam['instructions'] ?? null);
$sectionAQuestions = [];
$sectionBQuestions = [];

foreach (($questions ?? []) as $question) {
    $settings = decode_json($question['settings'] ?? null);
    if (($settings['question_type'] ?? 'structured') === 'objective') {
        $sectionAQuestions[] = $question;
    } else {
        $sectionBQuestions[] = $question;
    }
}

if (empty($sectionBQuestions)) {
    $sectionBQuestions[] = null;
}
?>

<section class="workspace-hero teacher-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow"><?= e((string) ($exam['class_name'] ?? 'Class stream')) ?> · <?= e($exam['subject_name']) ?></span>
        <h2>Edit Exam</h2>
        <p>Manage exam timing, status, fullscreen control, and question prompts for this class stream.</p>
        <div class="hero-stat-line">
            <?php $submittedCount = (int) ($exam['submitted_count'] ?? 0); ?>
            <span><?= $submittedCount > 0 ? status_badge('submitted', $submittedCount . ' submitted') : status_badge(exam_state($exam)) ?></span>
            <span><strong><?= e((string) $exam['duration_minutes']) ?></strong> minutes</span>
            <span><strong><?= e((string) count($questions ?? [])) ?></strong> questions</span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong>E</strong><small>Edit</small></span>
        <a class="secondary-link icon-button" href="/teacher/exams"><?= ui_icon('exams') ?><span>Exams</span></a>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success"><?= e((string) $flash) ?></div>
<?php endif; ?>
<?php if (! empty($error)): ?>
    <div class="notice error"><?= e((string) $error) ?></div>
<?php endif; ?>

<form class="workspace-card form-panel create-work-form elevated-form-card" method="post" action="/teacher/exams/<?= e((string) $exam['id']) ?>/edit">
    <?= csrf_field() ?>

    <div class="workflow-strip" aria-label="Exam editing flow">
        <div class="workflow-step is-live">
            <strong>1</strong>
            <span><b>Review</b><small>Confirm the stream and paper status.</small></span>
        </div>
        <div class="workflow-step">
            <strong>2</strong>
            <span><b>Sections</b><small>Update objective and structured questions.</small></span>
        </div>
        <div class="workflow-step is-caution">
            <strong>3</strong>
            <span><b>Timing</b><small>Start time and duration control access.</small></span>
        </div>
        <div class="workflow-step is-ready">
            <strong>4</strong>
            <span><b>Protect</b><small>Existing attempts and marks remain intact.</small></span>
        </div>
    </div>

    <div class="workspace-head">
        <div>
            <span class="eyebrow">Exam Details</span>
            <h2><?= e((string) ($exam['class_name'] ?? 'Current class')) ?></h2>
            <p>Timing changes affect learner access, while submitted attempts remain locked for review.</p>
        </div>
        <span class="status-badge"><?= e($exam['subject_name']) ?> (<?= e($exam['subject_code']) ?>)</span>
    </div>

    <div class="form-grid">
        <label class="field">
            <span>Title</span>
            <input name="title" required value="<?= e((string) $exam['title']) ?>">
        </label>

        <label class="field">
            <span>Status</span>
            <select name="status">
                <?php foreach (['published' => 'Published', 'draft' => 'Draft', 'archived' => 'Archived'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= (string) $exam['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>

    <div class="form-grid">
        <?= school_time_controls('starts_at', 'Starts At', $exam['starts_at'] ?? null) ?>
        <label class="field">
            <span>Duration Minutes</span>
            <input name="duration_minutes" type="number" min="1" value="<?= e((string) $exam['duration_minutes']) ?>" required>
        </label>
        <label class="check-line standalone-check">
            <input type="checkbox" name="fullscreen_required" value="1" <?= ! empty($exam['fullscreen_required']) ? 'checked' : '' ?>>
            <span>Require fullscreen prompt</span>
        </label>
    </div>

    <label class="field">
        <span>Instructions</span>
        <textarea name="instructions" rows="3"><?= e((string) ($instructions['text'] ?? '')) ?></textarea>
    </label>

    <section class="question-builder exam-builder">
        <div class="workspace-head compact-head">
            <div>
                <span class="eyebrow">Section A</span>
                <h2>Objective questions</h2>
            </div>
        </div>

        <div class="exam-question-list" data-objective-list>
            <?php foreach ($sectionAQuestions as $index => $question): ?>
                <?php
                $prompt = is_array($question) ? decode_json($question['prompt'] ?? null) : [];
                $settings = is_array($question) ? decode_json($question['settings'] ?? null) : [];
                $options = is_array($settings['options'] ?? null) ? $settings['options'] : [];
                $correct = (string) ($settings['correct_option'] ?? '');
                ?>
                <div class="question-block objective-question-block" data-exam-question-block data-question-kind="objective">
                    <input type="hidden" name="objective_id[]" value="<?= is_array($question) ? e((string) $question['id']) : '' ?>">
                    <label class="field full-span">
                        <span>Objective <?= e((string) ($index + 1)) ?></span>
                        <textarea name="objective_prompt[]" rows="3"><?= e((string) ($prompt['text'] ?? '')) ?></textarea>
                    </label>
                    <?php foreach (['A', 'B', 'C', 'D'] as $label): ?>
                        <label class="field">
                            <span>Option <?= e($label) ?></span>
                            <input name="objective_option_<?= e(strtolower($label)) ?>[]" value="<?= e((string) ($options[$label] ?? '')) ?>">
                        </label>
                    <?php endforeach; ?>
                    <label class="field">
                        <span>Correct Answer</span>
                        <select name="objective_correct[]">
                            <option value="">Choose</option>
                            <?php foreach (['A', 'B', 'C', 'D'] as $label): ?>
                                <option value="<?= e($label) ?>" <?= $correct === $label ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>Marks</span>
                        <input name="objective_max_score[]" type="number" min="1" step="0.5" value="<?= is_array($question) ? e((string) (float) $question['max_score']) : '1' ?>">
                    </label>
                </div>
            <?php endforeach; ?>
        </div>

        <button class="secondary-button fit-button icon-button" type="button" data-add-exam-question data-target="[data-objective-list]" data-template="[data-objective-template]"><?= ui_icon('plus') ?><span>Add Objective</span></button>

        <template data-objective-template>
            <div class="question-block objective-question-block" data-exam-question-block data-question-kind="objective">
                <input type="hidden" name="objective_id[]" value="">
                <label class="field full-span">
                    <span>Objective</span>
                    <textarea name="objective_prompt[]" rows="3"></textarea>
                </label>
                <?php foreach (['A', 'B', 'C', 'D'] as $label): ?>
                    <label class="field">
                        <span>Option <?= e($label) ?></span>
                        <input name="objective_option_<?= e(strtolower($label)) ?>[]" value="">
                    </label>
                <?php endforeach; ?>
                <label class="field">
                    <span>Correct Answer</span>
                    <select name="objective_correct[]">
                        <option value="">Choose</option>
                        <?php foreach (['A', 'B', 'C', 'D'] as $label): ?>
                            <option value="<?= e($label) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field">
                    <span>Marks</span>
                    <input name="objective_max_score[]" type="number" min="1" step="0.5" value="1">
                </label>
            </div>
        </template>

        <div class="workspace-head compact-head section-b-head">
            <div>
                <span class="eyebrow">Section B</span>
                <h2>Structured questions</h2>
            </div>
        </div>

        <div class="exam-question-list" data-structured-list>
            <?php foreach ($sectionBQuestions as $index => $question): ?>
                <?php $prompt = is_array($question) ? decode_json($question['prompt'] ?? null) : []; ?>
                <div class="question-block" data-exam-question-block data-question-kind="structured">
                    <input type="hidden" name="structured_id[]" value="<?= is_array($question) ? e((string) $question['id']) : '' ?>">
                    <label class="field">
                        <span>Structured Question <?= e((string) ($index + 1)) ?></span>
                        <textarea name="structured_prompt[]" rows="5"><?= e((string) ($prompt['text'] ?? '')) ?></textarea>
                    </label>
                    <label class="field">
                        <span>Marks</span>
                        <input name="structured_max_score[]" type="number" min="1" step="0.5" value="<?= is_array($question) ? e((string) (float) $question['max_score']) : '10' ?>">
                    </label>
                </div>
            <?php endforeach; ?>
        </div>

        <button class="secondary-button fit-button icon-button" type="button" data-add-exam-question data-target="[data-structured-list]"><?= ui_icon('plus') ?><span>Add Structured</span></button>
    </section>

    <div class="action-bar sticky-actions">
        <span class="attempt-action-note">Learners see the updated paper rules according to the current publish status.</span>
        <button class="primary-button fit-button icon-button" type="submit" data-busy-label="Saving exam..."><?= ui_icon('mark') ?><span>Save Changes</span></button>
        <a class="secondary-link" href="/teacher/exams">Cancel</a>
    </div>
</form>

<?php if (($exam['status'] ?? '') !== 'archived'): ?>
    <section class="workspace-card danger-zone">
        <div class="workspace-head">
            <div>
                <span class="eyebrow">Safe Delete</span>
                <h2>Archive this exam</h2>
            </div>
        </div>
        <p>Archiving hides the paper from learners while keeping submitted attempts and exam history intact.</p>
        <form class="inline-form" method="post" action="/teacher/exams/<?= e((string) $exam['id']) ?>/archive">
            <?= csrf_field() ?>
            <button class="danger-button" type="submit" data-confirm-submit="Archive this exam and hide it from learners?">Archive Exam</button>
        </form>
    </section>
<?php endif; ?>

<script>
    (function () {
        function labelQuestion(clone, list) {
            var label = clone.querySelector('.field span');

            if (label) {
                label.textContent = clone.dataset.questionKind === 'objective'
                    ? 'Objective ' + (list.querySelectorAll('[data-exam-question-block]').length + 1)
                    : 'Structured Question ' + (list.querySelectorAll('[data-exam-question-block]').length + 1);
            }
        }

        document.querySelectorAll('[data-add-exam-question]').forEach(function (button) {
            button.addEventListener('click', function () {
                var list = document.querySelector(button.dataset.target);
                var template = button.dataset.template ? document.querySelector(button.dataset.template) : null;
                var source = list ? list.querySelector('[data-exam-question-block]:last-child') : null;

                if (!list) {
                    return;
                }

                var clone = template
                    ? template.content.firstElementChild.cloneNode(true)
                    : source && source.cloneNode(true);

                if (!clone) {
                    return;
                }

                clone.querySelectorAll('input, textarea, select').forEach(function (field) {
                    if (field.type === 'hidden') {
                        field.value = '';
                    } else if (field.tagName === 'SELECT') {
                        field.selectedIndex = 0;
                    } else if (field.type === 'number') {
                        field.value = clone.dataset.questionKind === 'objective' ? '1' : '10';
                    } else {
                        field.value = '';
                    }
                });

                labelQuestion(clone, list);

                list.appendChild(clone);
                (clone.querySelector('textarea, input:not([type="hidden"]), select') || clone).focus();
            });
        });
    }());
</script>
