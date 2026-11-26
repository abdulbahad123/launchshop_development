<?php

namespace App\Http\Helpers;

class Uploader
{
    /**
     * Canonical image extension => allowed server-detected MIME types.
     */
    private const IMAGE_MIME_MAP = [
        'jpg'  => ['image/jpeg', 'image/pjpeg'],
        'jpeg' => ['image/jpeg', 'image/pjpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
        'gif'  => ['image/gif'],
        'bmp'  => ['image/bmp', 'image/x-ms-bmp'],
        'ico'  => ['image/x-icon', 'image/vnd.microsoft.icon', 'image/png'],
        'avif' => ['image/avif'],
        'svg'  => ['image/svg+xml', 'text/plain', 'text/xml', 'application/xml'],
    ];

    /**
     * Receipt document extensions permitted alongside images.
     */
    private const RECEIPT_MIME_MAP = [
        'pdf' => ['application/pdf'],
    ];

    /**
     * Validate an uploaded file against allowed extensions and real server-detected MIME content.
     */
    public static function isValidUploadedFile($file, array $allowedExtensions = []): bool
    {
        try {
            self::assertSafeUpload($file, $allowedExtensions);
            return true;
        } catch (\InvalidArgumentException $e) {
            return false;
        }
    }

    /**
     * Assert that an uploaded file has an allowed extension and matching real MIME signature.
     */
    private static function assertSafeUpload($file, array $allowedExtensions = []): string
    {
        if (!is_object($file) || !method_exists($file, 'getClientOriginalExtension') || !method_exists($file, 'getRealPath')) {
            throw new \InvalidArgumentException('Invalid uploaded file.');
        }

        $realPath = $file->getRealPath();
        if (!$realPath || !is_file($realPath)) {
            throw new \InvalidArgumentException('Uploaded file is missing on disk.');
        }

        $mime = method_exists($file, 'getMimeType') ? strtolower((string) $file->getMimeType()) : '';
        if ($mime === '' && function_exists('mime_content_type')) {
            $mime = strtolower((string) @mime_content_type($realPath));
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        if ($ext === '') {
            // Handle browser-generated raster blobs (e.g. CropperJS canvas FormData without a filename).
            $blobMimeToExt = [
                'image/jpeg'  => 'jpg',
                'image/pjpeg' => 'jpg',
                'image/png'   => 'png',
                'image/webp'  => 'webp',
                'image/gif'   => 'gif',
            ];
            $ext = $blobMimeToExt[$mime] ?? '';
        }

        $allowedMap = self::IMAGE_MIME_MAP + self::RECEIPT_MIME_MAP;
        if (!empty($allowedExtensions)) {
            $allowedMap = array_intersect_key($allowedMap, array_flip(array_map('strtolower', $allowedExtensions)));
        }

        if ($ext === '' || !array_key_exists($ext, $allowedMap)) {
            throw new \InvalidArgumentException('Unsupported file extension: ' . $ext);
        }

        if ($mime === '' || !in_array($mime, $allowedMap[$ext], true)) {
            throw new \InvalidArgumentException('Uploaded file MIME type does not match extension.');
        }

        if ($ext === 'svg') {
            $head = @file_get_contents($realPath, false, null, 0, 65536);
            if ($head === false || stripos($head, '<svg') === false || preg_match('/<\?(php|=)/i', $head)) {
                throw new \InvalidArgumentException('Unsafe SVG payload rejected.');
            }
        }

        if ($ext === 'pdf') {
            $header = @file_get_contents($realPath, false, null, 0, 8);
            if ($header === false || !str_starts_with($header, '%PDF-')) {
                throw new \InvalidArgumentException('Invalid PDF signature.');
            }
        }

        return $ext;
    }

    /**
     * Sanitize an optional base filename to prevent directory traversal or hidden dotfiles.
     */
    private static function sanitizeBaseName(?string $desiredBaseName): string
    {
        if (!empty($desiredBaseName)) {
            $clean = preg_replace('/[^a-zA-Z0-9_\-]/', '_', basename($desiredBaseName));
            $clean = ltrim((string) $clean, '._-');
            if ($clean !== '') {
                return $clean;
            }
        }

        return sha1(time() . rand());
    }

    /**
     * Upload an image and convert it automatically to .webp (quality 82, preserving transparency).
     * Preserves SVG, GIF, and ICO in their native format.
     */
    public static function upload_picture($directory, $img, $desiredBaseName = null, $maxWidth = null, $maxHeight = null, $quality = 82): string
    {
        return self::upload_webp($directory, $img, $desiredBaseName, $maxWidth, $maxHeight, $quality);
    }

    /**
     * Upload a payment receipt (valid images converted to .webp, or genuine .pdf stored safely).
     */
    public static function upload_receipt($directory, $file, $desiredBaseName = null, $maxWidth = null, $maxHeight = null, $quality = 82): string
    {
        $ext = self::assertSafeUpload($file, array_merge(array_keys(self::IMAGE_MIME_MAP), array_keys(self::RECEIPT_MIME_MAP)));

        if ($ext === 'pdf') {
            @mkdir($directory, 0775, true);
            $newFileName = self::sanitizeBaseName($desiredBaseName) . '.pdf';
            $file->move($directory, $newFileName);
            return $newFileName;
        }

        return self::upload_webp($directory, $file, $desiredBaseName, $maxWidth, $maxHeight, $quality);
    }

    /**
     * Update an image: deletes the previous image and converts new upload automatically to .webp.
     */
    public static function update_picture($directory, $img, $old_img = null, $desiredBaseName = null, $maxWidth = null, $maxHeight = null, $quality = 82): string
    {
        // Validate the replacement upload before unlinking the previous file.
        self::assertSafeUpload($img, array_keys(self::IMAGE_MIME_MAP));

        if (!empty($old_img) && !str_contains((string) $old_img, '..')) {
            $oldImgPath = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . ltrim((string) $old_img, '/\\');
            if (is_file($oldImgPath)) {
                @unlink($oldImgPath);
            }
        }
        return self::upload_webp($directory, $img, $desiredBaseName, $maxWidth, $maxHeight, $quality);
    }

    /**
     * Converts an uploaded image to .webp (quality 82, preserving PNG transparency)
     * If image is SVG, GIF, or ICO, or if WebP is unsupported, saves with original validated extension.
     */
    public static function upload_webp($directory, $img, $desiredBaseName = null, $maxWidth = null, $maxHeight = null, $quality = 82): string
    {
        $ext = self::assertSafeUpload($img, array_keys(self::IMAGE_MIME_MAP));
        @mkdir($directory, 0775, true);
        $base = self::sanitizeBaseName($desiredBaseName);

        // SVG, GIF, and ICO are preserved as original vector / animated / icon formats
        if (in_array($ext, ['svg', 'gif', 'ico'], true) || !function_exists('imagewebp')) {
            $newFileName = $base . '.' . $ext;
            $img->move($directory, $newFileName);
            return $newFileName;
        }

        $sourcePath = $img->getRealPath();
        $newFileName = $base . '.webp';
        $destPath = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $newFileName;

        $converted = self::convertToWebp($sourcePath, $destPath, $maxWidth, $maxHeight, $quality);
        if ($converted) {
            return $newFileName;
        }

        // Fallback to verified image extension only after real MIME validation succeeded
        $fallbackName = $base . '.' . $ext;
        $img->move($directory, $fallbackName);
        return $fallbackName;
    }

    /**
     * Convert an image file on disk into a compressed WebP file with alpha transparency support.
     */
    public static function convertToWebp(string $sourcePath, string $destPath, ?int $maxWidth = null, ?int $maxHeight = null, int $quality = 82): bool
    {
        if (!function_exists('imagewebp') || !is_file($sourcePath)) {
            return false;
        }

        $data = @file_get_contents($sourcePath);
        if ($data === false) {
            return false;
        }

        $src = @imagecreatefromstring($data);
        if (!$src) {
            return false;
        }

        imagepalettetotruecolor($src);
        imagealphablending($src, true);
        imagesavealpha($src, true);

        $origWidth = imagesx($src);
        $origHeight = imagesy($src);

        if ($maxWidth && $maxHeight && ($origWidth > $maxWidth || $origHeight > $maxHeight)) {
            $ratio = min($maxWidth / $origWidth, $maxHeight / $origHeight);
            $newWidth = (int) max(1, round($origWidth * $ratio));
            $newHeight = (int) max(1, round($origHeight * $ratio));

            $dst = imagecreatetruecolor($newWidth, $newHeight);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
            imagefilledrectangle($dst, 0, 0, $newWidth, $newHeight, $transparent);

            imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);
            @imagedestroy($src);
            $src = $dst;
        }

        $dir = dirname($destPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $saved = @imagewebp($src, $destPath, $quality);
        @imagedestroy($src);

        return $saved;
    }
}
