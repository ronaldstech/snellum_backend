<?php

declare(strict_types=1);

namespace App\Service;

use finfo;
use RuntimeException;

final class UploadService
{
    /**
     * @param array{
     *     max_bytes: int,
     *     profile_dir: string,
     *     allowed_mime_to_ext: array<string, string>,
     *     ext_to_mime: array<string, string>
     * } $config
     */
    public function __construct(private readonly array $config)
    {
    }

    /**
     * Validates and stores an uploaded profile image.
     *
     * @return array{filename: string, path: string}
     */
    public function storeProfileImage(array $file): array
    {
        $this->assertValidUpload($file);

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $extension = $this->resolveExtension($tmpPath, (string) ($file['name'] ?? ''));

        $uploadDir = $this->config['profile_dir'];
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('Failed to create upload directory.', 500);
        }

        $filename = 'profile_' . bin2hex(random_bytes(12)) . '.' . $extension;
        $destination = $uploadDir . '/' . $filename;

        if (!move_uploaded_file($tmpPath, $destination)) {
            throw new RuntimeException('Failed to save uploaded image.', 500);
        }

        return [
            'filename' => $filename,
            'path' => $destination,
        ];
    }

    /**
     * Resolves an existing profile image file path and MIME type safely.
     *
     * @return array{path: string, mime: string}|null
     */
    public function findProfileImage(string $filename): ?array
    {
        if (preg_match('/^[a-zA-Z0-9_-]+\.(jpg|jpeg|png|gif|webp)$/i', $filename, $matches) !== 1) {
            return null;
        }

        $filePath = $this->config['profile_dir'] . '/' . $filename;
        if (!is_file($filePath)) {
            return null;
        }

        $ext = strtolower($matches[1]);
        $mime = $this->config['ext_to_mime'][$ext] ?? 'application/octet-stream';

        return [
            'path' => $filePath,
            'mime' => $mime,
        ];
    }

    private function assertValidUpload(array $file): void
    {
        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode !== UPLOAD_ERR_OK) {
            $errorMessages = [
                UPLOAD_ERR_INI_SIZE => 'Image exceeds server upload_max_filesize limit.',
                UPLOAD_ERR_FORM_SIZE => 'Image exceeds form MAX_FILE_SIZE limit.',
                UPLOAD_ERR_PARTIAL => 'Image was only partially uploaded.',
                UPLOAD_ERR_NO_FILE => 'No image file was uploaded.',
                UPLOAD_ERR_NO_TMP_DIR => 'Server is missing a temporary folder.',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write image to disk.',
                UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the upload.',
            ];

            throw new RuntimeException(
                $errorMessages[$errorCode] ?? 'Upload failed with error code ' . $errorCode . '.',
                400
            );
        }

        $fileSize = (int) ($file['size'] ?? 0);
        if ($fileSize <= 0 || $fileSize > $this->config['max_bytes']) {
            throw new RuntimeException('Image size must be between 1 byte and 10 MB.', 400);
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Invalid uploaded file.', 400);
        }
    }

    private function resolveExtension(string $tmpPath, string $originalName): string
    {
        $detectedMime = $this->detectMimeType($tmpPath);
        $allowedMimeToExt = $this->config['allowed_mime_to_ext'];

        if ($detectedMime !== '' && isset($allowedMimeToExt[$detectedMime])) {
            return $allowedMimeToExt[$detectedMime];
        }

        if ($detectedMime === '') {
            $origExt = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
            if ($origExt === 'jpeg') {
                return 'jpg';
            }
            if (isset($this->config['ext_to_mime'][$origExt])) {
                return $origExt;
            }
        }

        throw new RuntimeException(
            'Unsupported image type. Allowed types: JPEG, PNG, GIF, WEBP.',
            400
        );
    }

    private function detectMimeType(string $tmpPath): string
    {
        if (class_exists(finfo::class)) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmpPath);
            if (is_string($mime)) {
                return strtolower($mime);
            }
        }

        if (function_exists('mime_content_type')) {
            $mime = mime_content_type($tmpPath);
            if (is_string($mime)) {
                return strtolower($mime);
            }
        }

        return '';
    }
}
