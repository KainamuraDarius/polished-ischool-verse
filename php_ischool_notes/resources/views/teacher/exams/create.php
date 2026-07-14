<section class="workspace-hero teacher-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow">Exam setup</span>
        <h2>Create Digital Exam</h2>
        <p>Set timing, instructions, questions, and publish a controlled exam workspace.</p>
        <div class="hero-stat-line">
            <span><strong>A</strong> objectives</span>
            <span><strong>B</strong> structured</span>
            <span><strong>Time</strong> controlled</span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong>E</strong><small>Exam</small></span>
        <a class="secondary-link icon-button" href="/teacher/exams"><?= ui_icon('exams') ?><span>Back</span></a>
    </div>
</section>

<?php if (! empty($error)): ?>
    <div class="notice error action-notice">
        <span class="notice-icon"><?= ui_icon('archive') ?></span>
        <span>
            <strong>Could not create exam</strong>
            <small><?= e((string) $error) ?></small>
        </span>
    </div>
<?php endif; ?>

<form class="workspace-card form-panel create-work-form elevated-form-card" method="post" action="/teacher/exams">
    <?= csrf_field() ?>
    <?php $selectedClassId = (int) ($selected_class_id ?? 0); ?>

    <div class="workflow-strip" aria-label="Exam creation flow">
        <div class="workflow-step is-live">
            <strong>1</strong>
            <span><b>Class</b><small>Select the stream taking this exam.</small></span>
        </div>
        <div class="workflow-step">
            <strong>2</strong>
            <span><b>Paper</b><small>Build objective and structured sections.</small></span>
        </div>
        <div class="workflow-step is-caution">
            <strong>3</strong>
            <span><b>Clock</b><small>Start time plus duration controls closing.</small></span>
        </div>
        <div class="workflow-step is-ready">
            <strong>4</strong>
            <span><b>Lock</b><small>Attempts autosave, submit, and then lock.</small></span>
        </div>
    </div>

    <div class="workspace-head">
        <div>
            <span class="eyebrow">Exam Details</span>
            <h2>Paper setup</h2>
            <p>When the start time arrives, learners can open the exam. When duration ends, the attempt auto-submits for marking.</p>
        </div>
    </div>

    <div class="form-grid">
        <label class="field">
            <span>Class and Stream</span>
            <select name="class_id" required>
                <option value="">Choose class and stream</option>
                <?php foreach (($classes ?? []) as $class): ?>
                    <?php $learnerCount = (int) ($class['learner_count'] ?? 0); ?>
                    <option value="<?= e((string) $class['id']) ?>" <?= $selectedClassId === (int) $class['id'] ? 'selected' : '' ?>>
                        <?= e($class['display_name']) ?> · <?= e($class['name']) ?> (<?= e($class['code']) ?>) · <?= e((string) $learnerCount) ?> <?= $learnerCount === 1 ? 'learner' : 'learners' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="field">
            <span>Title</span>
            <input name="title" required placeholder="Biology Paper 1">
        </label>

        <?= school_time_controls('starts_at', 'Starts At', null, true) ?>

        <label class="field">
            <span>Duration Minutes</span>
            <input name="duration_minutes" type="number" min="1" value="30" required>
        </label>
    </div>

    <label class="field">
        <span>Instructions</span>
        <textarea name="instructions" rows="3" placeholder="Attempt all questions. Your work autosaves and auto-submits when time ends."></textarea>
    </label>

    <section class="question-builder exam-builder">
        <div class="workspace-head compact-head">
            <div>
                <span class="eyebrow">Section A</span>
                <h2>Objective questions</h2>
            </div>
        </div>

        <div class="exam-question-list" data-objective-list></div>

        <button class="secondary-button fit-button icon-button" type="button" data-add-exam-question data-target="[data-objective-list]" data-template="[data-objective-template]"><?= ui_icon('plus') ?><span>Add Objective</span></button>

        <template data-objective-template>
            <div class="question-block objective-question-block" data-exam-question-block data-question-kind="objective">
                <input type="hidden" name="objective_id[]" value="">
                <label class="field full-span">
                    <span>Objective</span>
                    <textarea name="objective_prompt[]" rows="3" placeholder="Example: Which raw material is needed for photosynthesis?"></textarea>
                </label>
                <label class="field">
                    <span>Option A</span>
                    <input name="objective_option_a[]" placeholder="Carbon dioxide">
                </label>
                <label class="field">
                    <span>Option B</span>
                    <input name="objective_option_b[]" placeholder="Nitrogen">
                </label>
                <label class="field">
                    <span>Option C</span>
                    <input name="objective_option_c[]" placeholder="Oxygen">
                </label>
                <label class="field">
                    <span>Option D</span>
                    <input name="objective_option_d[]" placeholder="Protein">
                </label>
                <label class="field">
                    <span>Correct Answer</span>
                    <select name="objective_correct[]">
                        <option value="">Choose</option>
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="C">C</option>
                        <option value="D">D</option>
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
            <?php for ($i = 1; $i <= 2; $i++): ?>
                <div class="question-block" data-exam-question-block data-question-kind="structured">
                    <input type="hidden" name="structured_id[]" value="">
                    <label class="field">
                        <span>Structured Question <?= e((string) $i) ?></span>
                        <textarea name="structured_prompt[]" rows="5" placeholder="<?= $i === 1 ? 'Describe the role of chlorophyll in photosynthesis.' : 'Optional second structured question.' ?>"></textarea>
                    </label>
                    <label class="field">
                        <span>Marks</span>
                        <input name="structured_max_score[]" type="number" min="1" step="0.5" value="10">
                    </label>
                </div>
            <?php endfor; ?>
        </div>

        <button class="secondary-button fit-button icon-button" type="button" data-add-exam-question data-target="[data-structured-list]"><?= ui_icon('plus') ?><span>Add Structured</span></button>
    </section>

    <div class="form-grid">
        <label class="check-line standalone-check">
            <input type="checkbox" name="fullscreen_required" value="1" checked>
            <span>Require fullscreen prompt</span>
        </label>
        <label class="field">
            <span>Status</span>
            <select name="status">
                <option value="published">Publish now</option>
                <option value="draft">Save as draft</option>
            </select>
        </label>
    </div>

    <div class="action-bar sticky-actions">
        <span class="attempt-action-note">Published exams open at the scheduled time and close automatically after the duration.</span>
        <button class="primary-button fit-button icon-button" type="submit" data-busy-label="Creating exam..."><?= ui_icon('mark') ?><span>Create Exam</span></button>
        <a class="secondary-link" href="/teacher/exams">Cancel</a>
    </div>
</form>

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
