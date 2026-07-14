<!doctype html>
<?php
$currentPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$role = (string) ($user['role'] ?? 'workspace');
$displayName = (string) ($user['name'] ?? 'Module user');
$letters = preg_replace('/[^A-Za-z]/', '', $displayName) ?: 'IS';
$initials = strtoupper(substr($letters, 0, 2));
$isDashboard = $currentPath === '/' || str_ends_with($currentPath, '/dashboard');
$layoutFlash = isset($flash) && trim((string) $flash) !== '' ? (string) $flash : '';
$layoutError = isset($error) && trim((string) $error) !== '' ? (string) $error : '';
$contentHasNotice = is_string($content ?? null) && str_contains((string) $content, 'class="notice');

if ($layoutFlash === '') {
    $pulledFlash = flash('status');
    $layoutFlash = is_scalar($pulledFlash) ? (string) $pulledFlash : '';
}

if ($layoutError === '') {
    $pulledError = flash('error');
    $layoutError = is_scalar($pulledError) ? (string) $pulledError : '';
}
?>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'iSchool Notes') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(asset_url('/assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body class="school-portal role-<?= e($role) ?><?= $isDashboard ? ' page-dashboard' : '' ?>">
    <button class="mobile-menu-toggle" type="button" data-mobile-menu-toggle aria-controls="module-sidebar" aria-expanded="false" aria-label="Open navigation">
        <span></span>
        <span></span>
        <span></span>
    </button>
    <div class="mobile-sidebar-backdrop" data-mobile-sidebar-backdrop></div>
    <div class="app-shell">
        <aside class="sidebar" id="module-sidebar" data-mobile-sidebar>
            <a class="brand" href="/">
                <span class="brand-mark"><span>IS</span></span>
                <span class="brand-copy">
                    <strong>iSchool Notes</strong>
                    <small>Secondary eLearning</small>
                </span>
            </a>
            <nav class="side-nav">
                <span class="side-nav-title">Navigation</span>
                <a class="<?= e(nav_class('/', $currentPath)) ?>" href="/"><?= ui_icon('dashboard') ?><span>Dashboard</span></a>
                <?php if (($user['role'] ?? '') === 'student'): ?>
                    <a class="<?= e(nav_class('/student/subjects', $currentPath)) ?>" href="/student/subjects"><?= ui_icon('classes') ?><span>My Subjects</span></a>
                    <a class="<?= e(nav_class('/student/notes', $currentPath)) ?>" href="/student/notes"><?= ui_icon('notes') ?><span>My Notes</span></a>
                    <a class="<?= e(nav_class('/student/assignments', $currentPath)) ?>" href="/student/assignments"><?= ui_icon('assignments') ?><span>Assignments</span></a>
                    <a class="<?= e(nav_class('/student/exams', $currentPath)) ?>" href="/student/exams"><?= ui_icon('exams') ?><span>Exams</span></a>
                <?php else: ?>
                    <a class="<?= e(nav_class('/teacher/classes', $currentPath)) ?>" href="/teacher/classes"><?= ui_icon('classes') ?><span>My Classes</span></a>
                    <a class="<?= e($currentPath === '/teacher/notes' || (bool) preg_match('#^/teacher/notes/[0-9]+/edit$#', $currentPath) ? 'active' : '') ?>" href="/teacher/notes"><?= ui_icon('notes') ?><span>Created Notes</span></a>
                    <a class="<?= e(nav_class('/teacher/notes/create', $currentPath)) ?>" href="/teacher/notes/create"><?= ui_icon('notes') ?><span>Create Note</span></a>
                    <a class="<?= e(nav_class('/teacher/assignments', $currentPath)) ?>" href="/teacher/assignments"><?= ui_icon('assignments') ?><span>Assignments</span></a>
                    <a class="<?= e(nav_class('/teacher/exams', $currentPath)) ?>" href="/teacher/exams"><?= ui_icon('exams') ?><span>Exams</span></a>
                <?php endif; ?>
            </nav>
            <div class="sidebar-account">
                <span class="user-chip">
                    <span class="user-avatar"><?= e($initials) ?></span>
                    <span>
                        <strong><?= e($displayName) ?></strong>
                        <small><?= e(ucfirst($role)) ?> · <?= e((string) ($user['login_id'] ?? '')) ?></small>
                    </span>
                </span>
                <form method="post" action="/logout">
                    <?= csrf_field() ?>
                    <button class="secondary-button compact-button icon-button" type="submit"><?= ui_icon('logout') ?><span>Sign out</span></button>
                </form>
            </div>
        </aside>

        <main class="main">
            <header class="topbar">
                <div class="topbar-heading">
                    <span class="eyebrow">Module B · <?= e(ucfirst($role)) ?></span>
                    <h1><?= e($title ?? 'Workspace') ?></h1>
                </div>
            </header>

            <?php if (! $contentHasNotice && ($layoutFlash !== '' || $layoutError !== '')): ?>
                <div class="feedback-stack floating-feedback" aria-live="polite">
                    <?php if ($layoutFlash !== ''): ?>
                        <div class="notice success" role="status"><?= e($layoutFlash) ?></div>
                    <?php endif; ?>
                    <?php if ($layoutError !== ''): ?>
                        <div class="notice error" role="alert"><?= e($layoutError) ?></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?= $content ?>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= e(asset_url('/assets/js/app.js')) ?>"></script>
    <script src="<?= e(asset_url('/assets/js/pdf-paper-viewer.js')) ?>"></script>
    <script src="<?= e(asset_url('/assets/js/annotation-workspace.js')) ?>"></script>
    <script src="<?= e(asset_url('/assets/js/exam-workspace.js')) ?>"></script>
</body>
</html>
