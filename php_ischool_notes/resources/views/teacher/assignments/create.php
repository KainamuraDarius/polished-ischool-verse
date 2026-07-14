<section class="workspace-hero teacher-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow">Assignment setup</span>
        <h2>Create Assignment</h2>
        <p>Build questions learners can answer with typing, drawings, annotations, and uploads.</p>
        <div class="hero-stat-line">
            <span><strong>Class</strong> stream</span>
            <span><strong>Due</strong> date</span>
            <span><strong>Marks</strong> ready</span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong>A</strong><small>Work</small></span>
        <a class="secondary-link icon-button" href="/teacher/assignments"><?= ui_icon('assignments') ?><span>Back</span></a>
    </div>
</section>

<?php if (! empty($error)): ?>
    <div class="notice error action-notice">
        <span class="notice-icon"><?= ui_icon('archive') ?></span>
        <span>
            <strong>Could not create assignment</strong>
            <small><?= e((string) $error) ?></small>
        </span>
    </div>
<?php endif; ?>

<form class="workspace-card form-panel create-work-form elevated-form-card" method="post" action="/teacher/assignments">
    <?= csrf_field() ?>
    <?php $selectedClassId = (int) ($selected_class_id ?? 0); ?>

    <div class="workflow-strip" aria-label="Assignment creation flow">
        <div class="workflow-step is-live">
            <strong>1</strong>
            <span><b>Class</b><small>Select the exact stream that receives the work.</small></span>
        </div>
        <div class="workflow-step">
            <strong>2</strong>
            <span><b>Numbers</b><small>Add as many questions as this test needs.</small></span>
        </div>
        <div class="workflow-step is-caution">
            <strong>3</strong>
            <span><b>Timing</b><small>Open and due times use the school clock.</small></span>
        </div>
        <div class="workflow-step is-ready">
            <strong>4</strong>
            <span><b>Publish</b><small>Learners answer by typing, drawing, and uploading.</small></span>
        </div>
    </div>

    <div class="workspace-head">
        <div>
            <span class="eyebrow">Assignment Details</span>
            <h2>Where this work belongs</h2>
            <p>Learners will not download anything. Their typed answer, annotations, and evidence stay inside the workspace for teacher marking.</p>
        </div>
    </div>

    <div class="form-grid">
        <label class="field">
            <span>Class and Stream</span>
            <select name="class_id" required>
                <option value="">Choose class and stream</option>
                <?php foreach (($classes ?? []) as $class): ?>
                    <option value="<?= e((string) $class['id']) ?>" <?= $selectedClassId === (int) $class['id'] ? 'selected' : '' ?>>
                        <?= e($class['display_name']) ?> · <?= e($class['name']) ?> (<?= e($class['code']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="field">
            <span>Title</span>
            <input name="title" required placeholder="Photosynthesis Practice">
        </label>

        <?= school_time_controls('available_from', 'Opens At') ?>

        <?= school_time_controls('due_at', 'Due At') ?>
    </div>

    <label class="field">
        <span>Instructions</span>
        <textarea name="instructions" rows="3" placeholder="Answer on the screen. You may type, draw, annotate, or attach a photo."></textarea>
    </label>

    <section class="question-builder">
        <div class="workspace-head compact-head">
            <div>
                <span class="eyebrow">Questions</span>
                <h2>Learner work prompts</h2>
            </div>
        </div>

        <div class="assignment-question-list" data-assignment-question-list>
            <?php for ($i = 1; $i <= 2; $i++): ?>
                <div class="question-block" data-assignment-question-block>
                    <input type="hidden" name="question_id[]" value="">
                    <label class="field">
                        <span>Number <?= e((string) $i) ?></span>
                        <textarea name="question_prompt[]" rows="5" <?= $i === 1 ? 'required' : '' ?> placeholder="<?= $i === 1 ? 'Explain the process of photosynthesis. You may include a labelled drawing.' : 'Optional second number/question.' ?>"></textarea>
                    </label>
                    <label class="field">
                        <span>Marks</span>
                        <input name="question_max_score[]" type="number" min="1" step="0.5" value="10">
                    </label>
                </div>
            <?php endfor; ?>
        </div>

        <button class="secondary-button fit-button icon-button" type="button" data-add-assignment-question><?= ui_icon('plus') ?><span>Add Number</span></button>
    </section>

    <div class="form-grid">
        <label class="field">
            <span>Status</span>
            <select name="status">
                <option value="published">Publish now</option>
                <option value="draft">Save as draft</option>
            </select>
        </label>
    </div>

    <div class="action-bar sticky-actions">
        <span class="attempt-action-note">After creation, the assignment appears for the selected stream at the opening time.</span>
        <button class="primary-button fit-button icon-button" type="submit" data-busy-label="Creating assignment..."><?= ui_icon('mark') ?><span>Create Assignment</span></button>
        <a class="secondary-link" href="/teacher/assignments">Cancel</a>
    </div>
</form>
