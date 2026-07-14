<?php

declare(strict_types=1);

namespace ISchoolNotes\Services;

use RuntimeException;

final class UploadService
{
    public function __construct(private readonly array $config)
    {
    }

    public function store(?array $file): ?array
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('The upload did not complete successfully.');
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > (int) $this->config['max_bytes']) {
            throw new RuntimeException('The selected file is too large or empty.');
        }

        $originalName = basename((string) ($file['name'] ?? 'upload'));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (! in_array($extension, $this->config['allowed_extensions'], true)) {
            throw new RuntimeException('This file type is not allowed.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $mimeType = $this->detectMimeType($tmpPath);

        if (! $this->mimeTypeAllowed($mimeType)) {
            throw new RuntimeException('This upload type is not allowed.');
        }

        $relativeDirectory = 'storage/uploads/' . date('Y/m');
        $absoluteDirectory = dirname(__DIR__, 2) . '/' . $relativeDirectory;

        if (! is_dir($absoluteDirectory) && ! mkdir($absoluteDirectory, 0775, true) && ! is_dir($absoluteDirectory)) {
            throw new RuntimeException('Could not prepare upload storage.');
        }

        $filename = bin2hex(random_bytes(20)) . '.' . $extension;
        $absolutePath = $absoluteDirectory . '/' . $filename;

        if (! move_uploaded_file($tmpPath, $absolutePath)) {
            throw new RuntimeException('Could not store the uploaded file.');
        }

        return [
            'storage_path' => $relativeDirectory . '/' . $filename,
            'original_filename' => $originalName,
            'mime_type' => $mimeType,
            'size_bytes' => $size,
            'metadata' => [
                'extension' => $extension,
            ],
        ];
    }

    public function storeMany(?array $files): array
    {
        if ($files === null || ! isset($files['name'])) {
            return [];
        }

        if (! is_array($files['name'])) {
            $stored = $this->store($files);
            return $stored === null ? [] : [$stored];
        }

        $storedFiles = [];
        foreach ($files['name'] as $index => $name) {
            $file = [
                'name' => $name,
                'type' => is_array($files['type'] ?? null) ? ($files['type'][$index] ?? null) : null,
                'tmp_name' => is_array($files['tmp_name'] ?? null) ? ($files['tmp_name'][$index] ?? null) : null,
                'error' => is_array($files['error'] ?? null) ? ($files['error'][$index] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE,
                'size' => is_array($files['size'] ?? null) ? ($files['size'][$index] ?? 0) : 0,
            ];

            $stored = $this->store($file);
            if ($stored !== null) {
                $storedFiles[] = $stored;
            }
        }

        return $storedFiles;
    }

    private function detectMimeType(string $tmpPath): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($tmpPath);

        return is_string($mimeType) ? $mimeType : 'application/octet-stream';
    }

    private function mimeTypeAllowed(string $mimeType): bool
    {
        if (in_array($mimeType, $this->config['allowed_mime_exact'], true)) {
            return true;
        }

        foreach ($this->config['allowed_mime_prefixes'] as $prefix) {
            if (str_starts_with($mimeType, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
