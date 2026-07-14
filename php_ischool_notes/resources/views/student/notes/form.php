<?php
$isEdit = is_array($note ?? null);
$content = $isEdit ? decode_json($note['content'] ?? null) : [];
$resourceLinks = $content['resource_links'] ?? [];
$selectedSubject = (int) ($note['subject_id'] ?? 0);
$chapterTitle = (string) ($content['chapter_title'] ?? ($note['chapter_title'] ?? ''));
$topicTitle = (string) ($content['topic_title'] ?? ($note['topic_title'] ?? ''));
$progress = (int) ($note['completion_percent'] ?? 0);
$isTeacherNote = $isEdit && ! empty($note['is_teacher_note']);
$lastPosition = $isTeacherNote ? decode_json($note['last_position'] ?? null) : [];
$readerText = trim((string) ($content['plain_text'] ?? ''));
$readerBlocks = preg_split('/\R{2,}/', $readerText) ?: [];
$readerPages = [];
$readerPageSize = 900;
$readerBuffer = '';

foreach ($readerBlocks as $block) {
    $block = trim((string) $block);
    if ($block === '') {
        continue;
    }

    $candidate = $readerBuffer === '' ? $block : $readerBuffer . "\n\n" . $block;
    if ($readerBuffer !== '' && strlen($candidate) > $readerPageSize) {
        $readerPages[] = $readerBuffer;
        $readerBuffer = $block;
    } else {
        $readerBuffer = $candidate;
    }
}

if ($readerBuffer !== '') {
    $readerPages[] = $readerBuffer;
}

if ($isTeacherNote && empty($readerPages)) {
    $readerPages[] = 'No written content has been added to this teacher note yet.';
}

$readerTotalPages = max(1, count($readerPages));
$readerCurrentPage = max(1, min($readerTotalPages, (int) ($lastPosition['current_page'] ?? 1)));
$readerFurthestPage = max($readerCurrentPage, min($readerTotalPages, (int) ($lastPosition['furthest_page'] ?? $readerCurrentPage)));
$readingMinutes = (int) ceil(max(0, (int) ($note['time_spent_seconds'] ?? 0)) / 60);
?>

<section class="workspace-hero learner-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow"><?= $isEdit ? e($note['subject_name'] ?? 'My Notes') : 'My Notes' ?></span>
        <h2><?= $isEdit ? e($note['title']) : 'Create Note' ?></h2>
        <p><?= $isTeacherNote ? 'Read this teacher note page by page. Your furthest page and reading time are shared with your teacher.' : 'Write, attach media, add resources, and keep personal revision notes in one workspace.' ?></p>
        <div class="hero-stat-line">
            <?php if ($isTeacherNote): ?>
                <span><strong><?= e((string) $progress) ?>%</strong> read</span>
                <span><strong><?= e((string) $readerFurthestPage) ?>/<?= e((string) $readerTotalPages) ?></strong> pages</span>
            <?php else: ?>
                <span><strong>Personal</strong> note</span>
            <?php endif; ?>
            <?php if ($isEdit): ?>
                <span><strong>v<?= e((string) $note['current_version']) ?></strong> version</span>
            <?php else: ?>
                <span><strong>New</strong> note</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong>N</strong><small><?= $isEdit ? 'Edit' : 'Create' ?></small></span>
        <a class="secondary-link icon-button" href="/student/notes"><?= ui_icon('notes') ?><span>All Notes</span></a>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success"><?= e((string) $flash) ?></div>
<?php endif; ?>
<?php if (! empty($error)): ?>
    <div class="notice error"><?= e((string) $error) ?></div>
<?php endif; ?>

<?php if ($isTeacherNote): ?>
    <section
        class="workspace-card teacher-note-reader-card elevated-form-card"
        data-teacher-note-reader
        data-progress-url="/student/notes/<?= e((string) $note['id']) ?>/progress"
        data-csrf-token="<?= e(\ISchoolNotes\Core\Csrf::token()) ?>"
        data-start-page="<?= e((string) $readerCurrentPage) ?>"
        data-furthest-page="<?= e((string) $readerFurthestPage) ?>"
    >
        <div class="workspace-head">
            <div>
                <span class="eyebrow">Teacher Note Reader</span>
                <h2>Read page by page</h2>
            </div>
            <span class="status-pill" data-reader-save-status><?= $progress > 0 ? 'Progress saved' : 'Ready to start' ?></span>
        </div>

        <div class="reader-progress-line">
            <span>Reading progress</span>
            <strong data-reader-progress-text><?= e((string) $progress) ?>%</strong>
            <div class="progress-track"><span data-reader-progress-bar style="width: <?= e((string) max(0, min(100, $progress))) ?>%"></span></div>
            <small data-reader-page-label>Page <?= e((string) $readerCurrentPage) ?> of <?= e((string) $readerTotalPages) ?></small>
        </div>

        <div class="teacher-note-reader-window">
            <?php foreach ($readerPages as $index => $page): ?>
                <article class="reader-page <?= ($index + 1) === $readerCurrentPage ? 'is-active' : '' ?>" data-reader-page="<?= e((string) ($index + 1)) ?>">
                    <span class="reader-page-kicker">Page <?= e((string) ($index + 1)) ?></span>
                    <div><?= nl2br(e($page)) ?></div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="reader-controls">
            <button class="secondary-button icon-button" type="button" data-reader-prev><span>Previous</span></button>
            <span class="reader-time">Reading time: <?= e((string) $readingMinutes) ?> min</span>
            <button class="primary-button fit-button icon-button" type="button" data-reader-next><span>Next page</span></button>
        </div>
    </section>
<?php endif; ?>

<form class="note-editor note-editor-form" data-note-editor <?= $isEdit ? 'data-autosave-url="/student/notes/' . e((string) $note['id']) . '/autosave"' : '' ?> method="post" enctype="multipart/form-data" action="<?= e($action) ?>">
    <?= csrf_field() ?>

    <section class="workspace-card note-setup-card elevated-form-card">
        <div class="workspace-head">
            <div>
                <span class="eyebrow">Note Details</span>
                <h2>Organize the note</h2>
            </div>
            <span class="status-pill" data-note-save-status><?= $isEdit ? 'Autosave ready' : 'Save to enable autosave' ?></span>
        </div>

        <?php if ($isTeacherNote): ?>
            <div class="progress-line" aria-label="Teacher note reading progress">
                <span>Teacher note progress</span>
                <strong data-reader-form-progress><?= e((string) $progress) ?>%</strong>
                <div class="progress-track"><span data-reader-form-progress-bar style="width: <?= e((string) max(0, min(100, $progress))) ?>%"></span></div>
            </div>
            <input name="completion_percent" type="hidden" value="<?= e((string) $progress) ?>" data-reader-progress-input>
        <?php else: ?>
            <div class="note-scope-line">
                <span>Personal note</span>
                <small>Teacher reading progress is tracked only on notes created by a teacher.</small>
            </div>
        <?php endif; ?>

        <div class="note-editor-grid details-grid">
            <label class="field">
                <span>Title</span>
                <input name="title" value="<?= e((string) ($note['title'] ?? '')) ?>" placeholder="Example: Photosynthesis revision notes" required>
            </label>

            <label class="field">
                <span>Subject</span>
                <select name="subject_id" data-subject-select required>
                    <option value="">Choose subject</option>
                    <?php foreach (($subjects ?? []) as $subject): ?>
                        <option value="<?= e((string) $subject['id']) ?>" <?= $selectedSubject === (int) $subject['id'] ? 'selected' : '' ?>>
                            <?= e($subject['name']) ?> (<?= e($subject['code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="field">
                <span>Chapter / Unit</span>
                <input name="chapter_title" value="<?= e($chapterTitle) ?>" placeholder="e.g. Nutrition in Plants">
            </label>

            <label class="field">
                <span>Topic</span>
                <input name="topic_title" value="<?= e($topicTitle) ?>" placeholder="e.g. Photosynthesis">
            </label>

            <label class="field">
                <span>Add images, GIFs, PDFs, videos, or audio files</span>
                <span class="upload-drop">
                    <?= ui_icon('upload') ?>
                    <strong>Add files</strong>
                    <small>Images, PDFs, videos, GIFs, and audio are supported.</small>
                    <input name="attachments[]" type="file" multiple data-file-list-target="#student-note-files">
                </span>
            </label>
        </div>
        <div class="selected-file-list" id="student-note-files"></div>
    </section>

    <section class="workspace-card note-paper-card elevated-form-card">
        <div class="workspace-head">
            <div>
                <span class="eyebrow">Interactive Note</span>
                <h2>Learning content</h2>
            </div>
            <span class="status-badge">Autosave checks every 20s</span>
        </div>

        <div class="note-compose-grid">
            <label class="field note-body-field">
                <span>Note body</span>
                <textarea class="note-textarea guided-note-paper" name="body" rows="5" data-autogrow placeholder="Write explanations, examples, definitions, diagrams to draw later, or a revision summary here."><?= e((string) ($content['plain_text'] ?? '')) ?></textarea>
            </label>

            <aside class="note-side-panel">
                <div class="side-panel-block">
                    <h3>Resource Links</h3>
                    <label class="field">
                        <span>One link per line</span>
                        <textarea name="resource_links" rows="6" placeholder="Paste image, video, GIF, simulation, or research links here."><?= e(implode("\n", is_array($resourceLinks) ? $resourceLinks : [])) ?></textarea>
                    </label>
                </div>
            </aside>
        </div>

        <?php if (! empty($resourceLinks) && is_array($resourceLinks)): ?>
            <div class="resource-list">
                <?php foreach ($resourceLinks as $link): ?>
                    <a href="<?= e((string) $link) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) $link) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if (! empty($attachments)): ?>
        <section class="workspace-card">
            <div class="workspace-head">
                <div>
                    <span class="eyebrow">Multimedia</span>
                    <h2>Attached resources</h2>
                </div>
            </div>
            <div class="attachment-grid">
                <?php foreach ($attachments as $attachment): ?>
                    <?= attachment_preview($attachment) ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <div class="action-bar sticky-actions">
        <button class="primary-button fit-button icon-button" type="submit"><?= ui_icon('mark') ?><span><?= e($method_label) ?></span></button>
        <a class="secondary-link" href="/student/notes">Cancel</a>
    </div>
</form>

<?php if (! empty($versions)): ?>
    <section class="workspace-card version-panel">
        <div class="panel-header">
            <h2>Version History</h2>
        </div>
        <div class="list-stack">
            <?php foreach ($versions as $version): ?>
                <div class="list-row">
                    <span>Version <?= e((string) $version['version_number']) ?></span>
                    <small><?= e((string) $version['reason']) ?> · <?= e(substr((string) $version['created_at'], 0, 16)) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if ($isEdit): ?>
    <script>
        (function () {
            var form = document.querySelector('[data-note-editor]');
            if (!form || !form.dataset.autosaveUrl) {
                return;
            }

            var dirty = false;
            var saving = false;
            var status = document.querySelector('[data-note-save-status]');

            function setStatus(message) {
                if (status) {
                    status.textContent = message;
                }
            }

            function autosave() {
                if (!dirty || saving) {
                    return;
                }

                saving = true;
                setStatus('Autosaving...');

                fetch(form.dataset.autosaveUrl, {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json'
                    }
                })
                    .then(function (response) {
                        return response.json();
                    })
                    .then(function (payload) {
                        if (payload.ok) {
                            dirty = false;
                            setStatus('Saved ' + payload.saved_at);
                            return;
                        }

                        setStatus(payload.message || 'Autosave failed');
                    })
                    .catch(function () {
                        setStatus('Offline: will retry');
                    })
                    .finally(function () {
                        saving = false;
                    });
            }

            form.addEventListener('input', function () {
                dirty = true;
                setStatus('Unsaved changes');
            });

            window.setInterval(autosave, 20000);
        }());
    </script>
<?php endif; ?>
