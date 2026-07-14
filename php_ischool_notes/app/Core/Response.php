<?php

declare(strict_types=1);

namespace ISchoolNotes\Core;

final class Response
{
    public static function html(string $content, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        echo $content;
    }

    public static function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_THROW_ON_ERROR);
    }

    public static function redirect(string $path, int $status = 302): void
    {
        http_response_code($status);
        header("Location: {$path}");
    }
}
