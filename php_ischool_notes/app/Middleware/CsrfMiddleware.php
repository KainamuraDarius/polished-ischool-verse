<?php

declare(strict_types=1);

namespace ISchoolNotes\Middleware;

use ISchoolNotes\Core\App;
use ISchoolNotes\Core\Csrf;
use ISchoolNotes\Core\Request;
use ISchoolNotes\Core\Response;
use ISchoolNotes\Core\Session;

final class CsrfMiddleware
{
    public function __invoke(Request $request, App $app): bool
    {
        if ($request->method() === 'GET') {
            return true;
        }

        if ($this->requestExceedsPostLimit()) {
            $message = 'The upload is too large for the current PHP request limit. Choose a smaller file or increase PHP post_max_size and upload_max_filesize.';

            if ($request->wantsJson()) {
                Response::json(['ok' => false, 'message' => $message], 413);
                return false;
            }

            Session::set('_flash.error', $message);
            Response::redirect($this->backPath(), 303);
            return false;
        }

        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        $payload = str_contains($contentType, 'application/json') ? $request->json() : $request->all();
        $token = $payload['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);

        if (Csrf::validate(is_string($token) ? $token : null)) {
            return true;
        }

        $message = 'Your session expired. Please try that action again.';

        if ($request->wantsJson()) {
            Response::json(['ok' => false, 'message' => $message], 419);
            return false;
        }

        Session::set('_flash.error', $message);
        Response::redirect($this->backPath(), 303);
        return false;
    }

    private function requestExceedsPostLimit(): bool
    {
        $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        $postLimit = $this->bytesFromPhpIni((string) ini_get('post_max_size'));

        return $contentLength > 0 && $postLimit > 0 && $contentLength > $postLimit;
    }

    private function bytesFromPhpIni(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return 0;
        }

        $unit = strtolower(substr($value, -1));
        $number = (float) $value;

        return match ($unit) {
            'g' => (int) ($number * 1024 * 1024 * 1024),
            'm' => (int) ($number * 1024 * 1024),
            'k' => (int) ($number * 1024),
            default => (int) $number,
        };
    }

    private function backPath(): string
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        $path = parse_url($referer, PHP_URL_PATH);
        $query = parse_url($referer, PHP_URL_QUERY);

        if (! is_string($path) || $path === '') {
            return '/';
        }

        return $query ? $path . '?' . $query : $path;
    }
}
