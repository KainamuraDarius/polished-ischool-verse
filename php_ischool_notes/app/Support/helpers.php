<?php

declare(strict_types=1);

use ISchoolNotes\Core\Csrf;
use ISchoolNotes\Core\Session;
use ISchoolNotes\Support\SchoolTime;

function env_value(string $key, mixed $default = null): mixed
{
    return $_ENV[$key] ?? $_SERVER[$key] ?? $default;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function asset_url(string $path): string
{
    $path = '/' . ltrim($path, '/');
    $file = dirname(__DIR__, 2) . '/public' . $path;
    $version = is_file($file) ? (string) filemtime($file) : '1';

    return $path . '?v=' . rawurlencode($version);
}

function old(string $key, mixed $default = ''): mixed
{
    $old = Session::pull('_old', []);
    Session::set('_old', $old);
    return $old[$key] ?? $default;
}

function flash(string $key, mixed $default = null): mixed
{
    return Session::pull("_flash.$key", $default);
}

function decode_json(?string $json, array $default = []): array
{
    if (! is_string($json) || trim($json) === '') {
        return $default;
    }

    $decoded = json_decode($json, true);
    return is_array($decoded) ? $decoded : $default;
}

function senior_level_label(mixed $level): string
{
    $labels = [
        1 => 'Senior One',
        2 => 'Senior Two',
        3 => 'Senior Three',
        4 => 'Senior Four',
        5 => 'Senior Five',
        6 => 'Senior Six',
    ];

    $level = (int) $level;
    return $labels[$level] ?? 'Senior Level';
}

function nav_class(string $href, string $currentPath): string
{
    if ($href === '/') {
        return $currentPath === '/' || str_ends_with($currentPath, '/dashboard') ? 'active' : '';
    }

    return str_starts_with($currentPath, $href) ? 'active' : '';
}

function ui_icon(string $name): string
{
    $paths = [
        'dashboard' => '<path d="M4 13h6V4H4v9zm10 7h6V4h-6v16zM4 20h6v-5H4v5z"/>',
        'classes' => '<path d="M4 6.5A2.5 2.5 0 0 1 6.5 4H20v14H6.5A2.5 2.5 0 0 0 4 20.5v-14z"/><path d="M8 8h8M8 12h7"/>',
        'notes' => '<path d="M6 4h9l3 3v13H6V4z"/><path d="M14 4v4h4M9 12h6M9 16h6"/>',
        'assignments' => '<path d="M7 4h10v16H7V4z"/><path d="M10 8h4M10 12h4M10 16h3"/>',
        'exams' => '<path d="M12 4a8 8 0 1 0 0 16 8 8 0 0 0 0-16z"/><path d="M12 8v5l3 2"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'edit' => '<path d="M5 19h4l10-10-4-4L5 15v4z"/><path d="M13 7l4 4"/>',
        'archive' => '<path d="M4 7h16v4H4V7z"/><path d="M7 11v8h10v-8M10 15h4"/>',
        'mark' => '<path d="M5 12l4 4L19 6"/>',
        'search' => '<path d="M11 18a7 7 0 1 1 0-14 7 7 0 0 1 0 14z"/><path d="M16 16l4 4"/>',
        'filter' => '<path d="M4 6h16l-6 7v5l-4 2v-7L4 6z"/>',
        'users' => '<path d="M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM3 21a6 6 0 0 1 12 0"/><path d="M17 11a3 3 0 1 0 0-6M17 15a5 5 0 0 1 4 6"/>',
        'upload' => '<path d="M12 16V4M7 9l5-5 5 5"/><path d="M5 16v4h14v-4"/>',
        'link' => '<path d="M10 13a5 5 0 0 0 7 0l2-2a5 5 0 0 0-7-7l-1 1"/><path d="M14 11a5 5 0 0 0-7 0l-2 2a5 5 0 0 0 7 7l1-1"/>',
        'logout' => '<path d="M10 5H5v14h5"/><path d="M14 8l4 4-4 4M18 12H9"/>',
    ];

    $path = $paths[$name] ?? $paths['dashboard'];
    return '<svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $path . '</svg>';
}

function status_badge(string $status, ?string $label = null): string
{
    $normalized = strtolower(trim($status));
    $classes = [
        'published' => 'status-published',
        'draft' => 'status-draft',
        'submitted' => 'status-submitted',
        'pending' => 'status-pending',
        'to_do' => 'status-pending',
        'marked' => 'status-marked',
        'released' => 'status-released',
        'locked' => 'status-locked',
        'active' => 'status-active',
        'open' => 'status-active',
        'scheduled' => 'status-scheduled',
        'upcoming' => 'status-scheduled',
        'missed' => 'status-closed',
        'closed' => 'status-closed',
        'archived' => 'status-archived',
    ];
    $class = $classes[$normalized] ?? 'status-draft';
    $text = $label ?? ucwords(str_replace('_', ' ', $normalized));

    return '<em class="status-badge inline ' . e($class) . '">' . e($text) . '</em>';
}

function short_datetime(mixed $value): string
{
    if (! is_string($value) || trim($value) === '') {
        return 'Not set';
    }

    $timestamp = strtotime($value);
    return $timestamp ? date('M j, g:i A', $timestamp) : 'Not set';
}

function school_time_controls(string $prefix, string $label, mixed $value = null, bool $required = false): string
{
    $parts = SchoolTime::parts($value);
    $requiredAttr = $required ? ' required' : '';
    $amSelected = $parts['period'] === 'AM' ? ' selected' : '';
    $pmSelected = $parts['period'] === 'PM' ? ' selected' : '';

    return '<fieldset class="field school-time-field">'
        . '<span>' . e($label) . '</span>'
        . '<div class="school-time-controls">'
        . '<input name="' . e($prefix) . '_date" type="date" value="' . e($parts['date']) . '"' . $requiredAttr . '>'
        . '<input name="' . e($prefix) . '_hour" type="number" min="1" max="12" inputmode="numeric" placeholder="5" value="' . e($parts['hour']) . '"' . $requiredAttr . '>'
        . '<input name="' . e($prefix) . '_minute" type="number" min="0" max="59" inputmode="numeric" step="1" value="' . e($parts['minute']) . '"' . $requiredAttr . '>'
        . '<select name="' . e($prefix) . '_period">'
        . '<option value="PM"' . $pmSelected . '>PM</option>'
        . '<option value="AM"' . $amSelected . '>AM</option>'
        . '</select>'
        . '</div>'
        . '</fieldset>';
}

function exam_state(array $exam): string
{
    $status = strtolower((string) ($exam['status'] ?? 'draft'));

    if ($status !== 'published') {
        return $status;
    }

    $now = time();
    $startsAt = ! empty($exam['starts_at']) ? strtotime((string) $exam['starts_at']) : null;
    $endsAt = ! empty($exam['ends_at']) ? strtotime((string) $exam['ends_at']) : null;

    if ($startsAt !== null && $startsAt > $now) {
        return 'scheduled';
    }

    if ($endsAt !== null && $endsAt <= $now) {
        return 'closed';
    }

    return 'active';
}

function assignment_state(array $assignment): string
{
    $availability = strtolower((string) ($assignment['availability_status'] ?? ''));

    if ($availability !== '') {
        return $availability === 'open' ? 'active' : $availability;
    }

    $status = strtolower((string) ($assignment['status'] ?? 'draft'));

    if ($status !== 'published') {
        return $status;
    }

    $now = time();
    $availableFrom = ! empty($assignment['available_from']) ? strtotime((string) $assignment['available_from']) : null;
    $dueAt = ! empty($assignment['due_at']) ? strtotime((string) $assignment['due_at']) : null;

    if ($availableFrom !== null && $availableFrom > $now) {
        return 'scheduled';
    }

    $allowLate = filter_var($assignment['allow_late_submissions'] ?? false, FILTER_VALIDATE_BOOL);

    if ($dueAt !== null && $dueAt <= $now && ! $allowLate) {
        return 'closed';
    }

    return 'active';
}

function attachment_preview(array $attachment, array $options = []): string
{
    $url = '/attachments/' . rawurlencode((string) $attachment['id']);
    $safeUrl = e($url);
    $name = e((string) $attachment['original_filename']);
    $mimeType = (string) ($attachment['mime_type'] ?? '');
    $contextLabel = trim((string) ($options['context_label'] ?? ''));
    $mode = (string) ($options['mode'] ?? 'preview');
    $caption = $contextLabel === ''
        ? '<span>' . $name . '</span>'
        : '<span><b>' . e($contextLabel) . '</b><small>' . $name . '</small></span>';

    if (str_starts_with($mimeType, 'image/')) {
        return '<figure class="attachment-preview"><img src="' . $safeUrl . '" alt="' . $name . '"><figcaption>' . $caption . '</figcaption></figure>';
    }

    if (str_starts_with($mimeType, 'video/')) {
        return '<figure class="attachment-preview"><video src="' . $safeUrl . '" controls></video><figcaption>' . $caption . '</figcaption></figure>';
    }

    if (str_starts_with($mimeType, 'audio/')) {
        return '<figure class="attachment-preview"><audio src="' . $safeUrl . '" controls></audio><figcaption>' . $caption . '</figcaption></figure>';
    }

    if ($mimeType === 'application/pdf') {
        if ($mode === 'summary') {
            return '<div class="attachment-preview attachment-file attachment-pdf-summary">'
                . $caption
                . '<small>Use the scrollable viewer below to review the full PDF.</small>'
                . '</div>';
        }

        $paperUrl = e($url . '#toolbar=0&navpanes=0&scrollbar=1');
        return '<figure class="attachment-preview attachment-preview-pdf paper-attachment">'
            . '<div class="pdf-paper-viewer" data-pdf-paper-viewer data-pdf-url="' . $safeUrl . '" data-pdf-title="' . $name . '">'
            . '<div class="pdf-paper-toolbar" aria-label="PDF paper controls">'
            . '<span><b>PDF paper</b><small data-pdf-status>Preparing viewer</small></span>'
            . '<button type="button" data-pdf-action="zoom-out" aria-label="Zoom out">-</button>'
            . '<span class="pdf-zoom-label" data-pdf-zoom>100%</span>'
            . '<button type="button" data-pdf-action="zoom-in" aria-label="Zoom in">+</button>'
            . '</div>'
            . '<div class="pdf-paper-pages" data-pdf-pages>'
            . '<div class="pdf-native-fallback" data-pdf-native-fallback><iframe src="' . $paperUrl . '" title="' . $name . '"></iframe></div>'
            . '</div>'
            . '</div>'
            . '<figcaption>' . $caption . '<a href="' . $safeUrl . '" target="_blank" rel="noopener">Open full paper</a></figcaption>'
            . '</figure>';
    }

    return '<div class="attachment-preview attachment-file">' . $caption . '<small>' . e($mimeType) . '</small></div>';
}
