<?php $instructions = decode_json($assignment['instructions'] ?? null); ?>

<section class="workspace-hero teacher-hero">
    <div>
        <span class="eyebrow"><?= e($assignment['subject_name']) ?></span>
        <h2><?= e($assignment['title']) ?></h2>
        <?php if (! empty($instructions['text'])): ?>
            <p><?= e((string) $instructions['text']) ?></p>
        <?php endif; ?>
    </div>
    <div class="hero-actions">
        <span class="status-pill"><?= e((string) count($answers ?? [])) ?> submitted</span>
        <a class="secondary-link" href="/teacher/assignments/<?= e((string) $assignment['id']) ?>/edit">Edit</a>
        <a class="secondary-link" href="/teacher/assignments">Assignments</a>
    </div>
</section>

<?php if (! empty($flash)): ?>
    <div class="notice success action-notice">
        <span class="notice-icon"><?= ui_icon('mark') ?></span>
        <span>
            <strong>Success</strong>
            <small><?= e((string) $flash) ?></small>
        </span>
    </div>
<?php endif; ?>

<section class="panel">
    <div class="panel-header">
        <h2>Submitted Work</h2>
    </div>
    <div class="list-stack">
        <?php foreach (($answers ?? []) as $answer): ?>
            <?php $prompt = decode_json($answer['prompt'] ?? null); ?>
            <a class="list-row assignment-row" href="/teacher/answers/<?= e((string) $answer['id']) ?>/mark">
                <span>
                    <?= e($answer['student_name']) ?>
                    <em class="todo-badge inline">Mark</em>
                    <?php if ((int) ($answer['submission_attachment_count'] ?? 0) > 0): ?>
                        <em class="status-badge inline status-active"><?= e((string) $answer['submission_attachment_count']) ?> evidence</em>
                    <?php endif; ?>
                    <small><?= e($answer['school_login_id']) ?></small>
                </span>
                <small><?= e((string) ($prompt['text'] ?? 'Question')) ?></small>
            </a>
        <?php endforeach; ?>
        <?php if (empty($answers)): ?>
            <div class="empty-state">No learner has submitted this assignment yet.</div>
        <?php endif; ?>
    </div>
</section>
