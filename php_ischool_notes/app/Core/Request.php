<?php

declare(strict_types=1);

namespace ISchoolNotes\Core;

final class Request
{
    private ?array $jsonPayload = null;

    public function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function path(): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = '/' . trim($uri, '/');
        return $path === '/' ? '/' : rtrim($path, '/');
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($_GET, $_POST);
    }

    public function file(string $key): ?array
    {
        $file = $_FILES[$key] ?? null;
        return is_array($file) ? $file : null;
    }

    public function json(): array
    {
        if ($this->jsonPayload !== null) {
            return $this->jsonPayload;
        }

        $body = file_get_contents('php://input');
        if (! is_string($body) || trim($body) === '') {
            $this->jsonPayload = [];
            return $this->jsonPayload;
        }

        $decoded = json_decode($body, true);
        $this->jsonPayload = is_array($decoded) ? $decoded : [];
        return $this->jsonPayload;
    }

    public function wantsJson(): bool
    {
        return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');
    }
}
