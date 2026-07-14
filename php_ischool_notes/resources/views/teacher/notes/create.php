<?php
$selectedClass = (int) ($selected_class_id ?? 0);
$selectedClassRecord = null;

foreach (($classes ?? []) as $class) {
    if ((int) $class['id'] === $selectedClass) {
        $selectedClassRecord = $class;
        break;
    }
}

$selectedClassLearners = (int) ($selectedClassRecord['learner_count'] ?? 0);
?>

<section class="workspace-hero teacher-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow">Teacher workspace</span>
        <h2>Create Guided Class Note</h2>
        <p>Create a guided note for a whole class and stream. Each learner in that class receives their own editable copy.</p>
        <div class="hero-stat-line">
            <span><strong>1</strong> class stream</span>
            <span><strong>2</strong> guided note</span>
            <span><strong>3</strong> resources</span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong>N</strong><small>Note</small></span>
        <a class="secondary-link icon-button" href="/teacher/notes"><?= ui_icon('notes') ?><span>Created Notes</span></a>
        <a class="secondary-link" href="/teacher/classes">My Classes</a>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success"><?= e((string) $flash) ?></div>
<?php endif; ?>
<?php if (! empty($error)): ?>
    <div class="notice error"><?= e((string) $error) ?></div>
<?php endif; ?>

<form class="note-editor" method="post" enctype="multipart/form-data" action="/teacher/notes">
    <?= csrf_field() ?>

    <section class="workspace-card note-setup-card elevated-form-card">
        <div class="workspace-head">
            <div>
                <span class="eyebrow">Destination</span>
                <h2>Class, stream, and topic</h2>
                <p>Create a note that will be copied to learners in the selected class and stream.</p>
            </div>
            <span class="status-pill">Teacher-created note</span>
        </div>

        <div class="note-editor-grid">
            <label class="field">
                <span>Class and Stream</span>
                <select name="class_id" data-class-select required>
                    <option value="">Choose class / stream</option>
                    <?php foreach (($classes ?? []) as $class): ?>
                        <?php $learnerCount = (int) ($class['learner_count'] ?? 0); ?>
                        <option
                            value="<?= e((string) $class['id']) ?>"
                            data-subject="<?= e((string) $class['subject_id']) ?>"
                            data-level="<?= e((string) $class['senior_level']) ?>"
                            data-learners="<?= e((string) $learnerCount) ?>"
                            <?= $learnerCount <= 0 ? 'disabled' : '' ?>
                            <?= $selectedClass === (int) $class['id'] ? 'selected' : '' ?>
                        >
                            <?= e($class['display_name']) ?> · <?= e($class['name']) ?> (<?= e($class['code']) ?>) · <?= e((string) $learnerCount) ?> learner<?= $learnerCount === 1 ? '' : 's' ?><?= $learnerCount <= 0 ? ' - unavailable' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="helper-text" data-class-learner-hint>
                    <?= $selectedClass > 0 && $selectedClassLearners <= 0 ? 'This class stream has no active learners yet, so notes cannot be copied there.' : 'Choose a class stream with active learners.' ?>
                </small>
            </label>

            <label class="field">
                <span>Subject</span>
                <input data-subject-label value="Choose a class first" readonly>
                <input name="subject_id" data-subject-select type="hidden">
            </label>

            <label class="field">
                <span>Chapter / Unit</span>
                <input name="chapter_title" placeholder="e.g. Nutrition in Plants">
            </label>

            <label class="field">
                <span>Topic</span>
                <input name="topic_title" placeholder="e.g. Photosynthesis">
            </label>

            <label class="field">
                <span>Title</span>
                <input name="title" required placeholder="e.g. Photosynthesis Teacher Guide">
            </label>

            <label class="field">
                <span>Attach learning resources</span>
                <span class="upload-drop">
                    <?= ui_icon('upload') ?>
                    <strong>Add files</strong>
                    <small>Images, PDFs, videos, GIFs, and audio are supported.</small>
                    <input name="attachments[]" type="file" multiple data-file-list-target="#teacher-note-files">
                </span>
            </label>
        </div>
        <div class="selected-file-list" id="teacher-note-files"></div>
    </section>

    <section class="workspace-card note-paper-card elevated-form-card">
        <div class="workspace-head">
            <div>
                <span class="eyebrow">Note Content</span>
                <h2>What the learner receives</h2>
                <p>Use this space for explanations, guided examples, revision instructions, and resources.</p>
            </div>
            <span class="status-badge status-draft">Autosave ready later</span>
        </div>

        <div class="editor-toolbar" aria-label="Writing tools">
            <button type="button" data-editor-insert="**bold text**">B</button>
            <button type="button" data-editor-insert="*italic text*">I</button>
            <button type="button" data-editor-insert="## Heading">H</button>
            <button type="button" data-editor-insert="- List item">List</button>
            <button type="button" data-editor-insert="[link text](https://)">Link</button>
            <button type="button" data-editor-insert="![image description](image-url)">Image</button>
            <button type="button" data-editor-insert="| Column | Column |\n| --- | --- |\n| Value | Value |">Table</button>
            <button type="button" data-editor-insert="==highlight==">Highlight</button>
        </div>

        <label class="field">
            <span>Note body</span>
            <textarea class="note-textarea guided-note-paper" name="body" rows="5" data-autogrow placeholder="Write the explanation, guided examples, instructions, or revision notes here."></textarea>
        </label>

        <div class="note-editor-grid note-resource-grid">
            <label class="field">
                <span><?= ui_icon('link') ?> Resource links</span>
                <small class="helper-text">One link per line. Add videos, simulations, reference pages, or diagrams.</small>
                <textarea name="resource_links" rows="4" placeholder="Paste video, simulation, image, GIF, or research links here."></textarea>
            </label>
        </div>
    </section>

    <div class="action-bar">
        <button class="primary-button fit-button icon-button" type="submit"><?= ui_icon('plus') ?><span>Create Guided Note</span></button>
        <a class="secondary-link" href="/teacher/classes">Cancel</a>
    </div>
</form>

<script>
    (function () {
        var classSelect = document.querySelector('[data-class-select]');
        var subject = document.querySelector('[data-subject-select]');
        var subjectLabel = document.querySelector('[data-subject-label]');
        var learnerHint = document.querySelector('[data-class-learner-hint]');

        if (!classSelect || !subject) {
            return;
        }

        function syncOptions() {
            var selected = classSelect.selectedOptions[0];
            var subjectId = selected ? (selected.dataset.subject || '') : '';
            var learners = selected ? Number(selected.dataset.learners || 0) : 0;

            subject.value = subjectId;
            if (subjectLabel) {
                subjectLabel.value = selected && selected.value ? selected.textContent.trim() : 'Choose a class first';
            }

            if (learnerHint) {
                learnerHint.textContent = selected && selected.value
                    ? learners + ' active learner' + (learners === 1 ? '' : 's') + ' will receive this note.'
                    : 'Choose a class stream with active learners.';
            }
        }

        classSelect.addEventListener('change', syncOptions);
        syncOptions();
    }());
</script>
