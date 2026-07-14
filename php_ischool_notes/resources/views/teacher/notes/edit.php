<?php
$content = decode_json($note['content'] ?? null);
$resourceLinks = $content['resource_links'] ?? [];
$chapterTitle = (string) ($content['chapter_title'] ?? ($note['chapter_title'] ?? ''));
$topicTitle = (string) ($content['topic_title'] ?? ($note['topic_title'] ?? ''));
$classUrl = ! empty($note['class_assignment_id']) ? '/teacher/classes/' . e((string) $note['class_assignment_id']) : '/teacher/classes';
?>

<section class="workspace-hero teacher-hero premium-hero">
    <div class="hero-copy">
        <span class="eyebrow"><?= e((string) ($note['class_name'] ?? 'Class note')) ?> · <?= e($note['subject_name']) ?></span>
        <h2>Edit Class Note</h2>
        <p>Update the teacher-created copy for <?= e($note['student_name']) ?> without touching private learner notes.</p>
        <div class="hero-stat-line">
            <span><strong>v<?= e((string) $note['current_version']) ?></strong> version</span>
            <span><strong><?= e((string) ($note['completion_percent'] ?? 0)) ?>%</strong> complete</span>
        </div>
    </div>
    <div class="hero-actions dashboard-action-cluster">
        <span class="hero-seal"><strong>N</strong><small>Edit</small></span>
        <a class="secondary-link icon-button" href="<?= $classUrl ?>"><?= ui_icon('classes') ?><span>Class</span></a>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success"><?= e((string) $flash) ?></div>
<?php endif; ?>
<?php if (! empty($error)): ?>
    <div class="notice error"><?= e((string) $error) ?></div>
<?php endif; ?>

<form class="note-editor note-editor-form" method="post" enctype="multipart/form-data" action="/teacher/notes/<?= e((string) $note['id']) ?>/edit">
    <?= csrf_field() ?>

    <section class="workspace-card note-setup-card elevated-form-card">
        <div class="workspace-head">
            <div>
                <span class="eyebrow">Note Details</span>
                <h2><?= e($note['student_name']) ?> · <?= e($note['school_login_id']) ?></h2>
            </div>
            <span class="status-badge"><?= e($note['subject_name']) ?> (<?= e($note['subject_code']) ?>)</span>
        </div>

        <div class="note-editor-grid details-grid">
            <label class="field">
                <span>Title</span>
                <input name="title" value="<?= e((string) $note['title']) ?>" required>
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
                    <input name="attachments[]" type="file" multiple data-file-list-target="#teacher-note-edit-files">
                </span>
            </label>
        </div>
        <div class="selected-file-list" id="teacher-note-edit-files"></div>
    </section>

    <section class="workspace-card note-paper-card elevated-form-card">
        <div class="workspace-head">
            <div>
                <span class="eyebrow">Class Content</span>
                <h2>Learning content</h2>
            </div>
            <span class="status-badge">Teacher managed</span>
        </div>

        <div class="note-compose-grid">
            <label class="field note-body-field">
                <span>Note body</span>
                <textarea class="note-textarea guided-note-paper" name="body" rows="5" data-autogrow><?= e((string) ($content['plain_text'] ?? '')) ?></textarea>
            </label>

            <aside class="note-side-panel">
                <div class="side-panel-block">
                    <h3>Resource Links</h3>
                    <label class="field">
                        <span>One link per line</span>
                        <textarea name="resource_links" rows="6"><?= e(implode("\n", is_array($resourceLinks) ? $resourceLinks : [])) ?></textarea>
                    </label>
                </div>

            </aside>
        </div>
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
        <button class="primary-button fit-button" type="submit">Save Class Note</button>
        <a class="secondary-link" href="<?= $classUrl ?>">Cancel</a>
    </div>
</form>

<section class="workspace-card danger-zone">
    <div class="workspace-head">
        <div>
            <span class="eyebrow">Safe Delete</span>
            <h2>Archive this learner copy</h2>
        </div>
    </div>
    <p>Archiving removes this note from the learner view while keeping version history in the system.</p>
    <form class="inline-form" method="post" action="/teacher/notes/<?= e((string) $note['id']) ?>/archive">
        <?= csrf_field() ?>
        <button class="danger-button" type="submit" data-confirm-submit="Archive this class note copy?">Archive Note</button>
    </form>
</section>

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
