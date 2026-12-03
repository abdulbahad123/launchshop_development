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
        return self::upload_cropped_webp($directory, $img, null, $desiredBaseName, $maxWidth, $maxHeight, $quality);
    }

    /**
     * Upload an image, optionally applying browser cropper coordinates server-side before saving as .webp.
     * Applying the crop on the server avoids corrupted browser <canvas> readback on privacy-hardened browsers.
     *
     * @param string $directory
     * @param mixed $img
     * @param array|string|null $cropData Optional CropperJS data ({x, y, width, height, rotate, scaleX, scaleY})
     * @param string|null $desiredBaseName
     * @param int|null $maxWidth
     * @param int|null $maxHeight
     * @param int $quality
     */
    public static function upload_cropped_webp($directory, $img, $cropData = null, $desiredBaseName = null, $maxWidth = null, $maxHeight = null, $quality = 82): string
    {
        $ext = self::assertSafeUpload($img, array_keys(self::IMAGE_MIME_MAP));
        @mkdir($directory, 0775, true);
        $base = self::sanitizeBaseName($desiredBaseName);

        $parsedCrop = null;
        if (is_string($cropData) && trim($cropData) !== '') {
            $decoded = json_decode($cropData, true);
            if (is_array($decoded)) {
                $parsedCrop = $decoded;
            }
        } elseif (is_array($cropData)) {
            $parsedCrop = $cropData;
        }

        // SVG, GIF, and ICO are preserved as original vector / animated / icon formats
        if (in_array($ext, ['svg', 'gif', 'ico'], true) || !function_exists('imagewebp')) {
            $newFileName = $base . '.' . $ext;
            $img->move($directory, $newFileName);
            return $newFileName;
        }

        $sourcePath = $img->getRealPath();
        $newFileName = $base . '.webp';
        $destPath = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $newFileName;

        $converted = self::convertToWebp($sourcePath, $destPath, $maxWidth, $maxHeight, $quality, $parsedCrop);
        if ($converted) {
            return $newFileName;
        }

        // Fallback to verified image extension only after real MIME validation succeeded
        $fallbackName = $base . '.' . $ext;
        $img->move($directory, $fallbackName);
        return $fallbackName;
    }

    /**
     * Normalize GD image orientation according to EXIF metadata (e.g. mobile camera portraits).
     */
    private static function applyExifOrientation($gdImage, string $sourcePath)
    {
        if (!function_exists('exif_read_data') || !is_file($sourcePath)) {
            return $gdImage;
        }

        $exif = @exif_read_data($sourcePath);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        switch ($orientation) {
            case 2:
                imageflip($gdImage, IMG_FLIP_HORIZONTAL);
                break;
            case 3:
                $rotated = @imagerotate($gdImage, 180, 0);
                if ($rotated) {
                    @imagedestroy($gdImage);
                    $gdImage = $rotated;
                }
                break;
            case 4:
                imageflip($gdImage, IMG_FLIP_VERTICAL);
                break;
            case 5:
                imageflip($gdImage, IMG_FLIP_VERTICAL);
                $rotated = @imagerotate($gdImage, -90, 0);
                if ($rotated) {
                    @imagedestroy($gdImage);
                    $gdImage = $rotated;
                }
                break;
            case 6:
                $rotated = @imagerotate($gdImage, -90, 0);
                if ($rotated) {
                    @imagedestroy($gdImage);
                    $gdImage = $rotated;
                }
                break;
            case 7:
                imageflip($gdImage, IMG_FLIP_HORIZONTAL);
                $rotated = @imagerotate($gdImage, -90, 0);
                if ($rotated) {
                    @imagedestroy($gdImage);
                    $gdImage = $rotated;
                }
                break;
            case 8:
                $rotated = @imagerotate($gdImage, 90, 0);
                if ($rotated) {
                    @imagedestroy($gdImage);
                    $gdImage = $rotated;
                }
                break;
        }

        return $gdImage;
    }

    /**
     * Convert an image file on disk into a compressed WebP file with alpha transparency support.
     */
    public static function convertToWebp(string $sourcePath, string $destPath, ?int $maxWidth = null, ?int $maxHeight = null, int $quality = 82, ?array $cropData = null): bool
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

        $src = self::applyExifOrientation($src, $sourcePath);
        imagepalettetotruecolor($src);
        imagealphablending($src, true);
        imagesavealpha($src, true);

        if (is_array($cropData) && isset($cropData['width'], $cropData['height']) && (float) $cropData['width'] > 0 && (float) $cropData['height'] > 0) {
            $scaleX = (float) ($cropData['scaleX'] ?? 1);
            $scaleY = (float) ($cropData['scaleY'] ?? 1);
            if ($scaleX < 0) {
                imageflip($src, IMG_FLIP_HORIZONTAL);
            }
            if ($scaleY < 0) {
                imageflip($src, IMG_FLIP_VERTICAL);
            }

            $rotate = (float) ($cropData['rotate'] ?? 0);
            if (abs($rotate) > 0.01 && ((int) round($rotate) % 360) !== 0) {
                $bg = imagecolorallocatealpha($src, 255, 255, 255, 127);
                $rotated = @imagerotate($src, -$rotate, $bg);
                if ($rotated) {
                    imagealphablending($rotated, true);
                    imagesavealpha($rotated, true);
                    @imagedestroy($src);
                    $src = $rotated;
                }
            }
        }

        $origWidth = imagesx($src);
        $origHeight = imagesy($src);

        $srcX = 0;
        $srcY = 0;
        $srcW = $origWidth;
        $srcH = $origHeight;
        $hasCrop = false;

        if (is_array($cropData) && isset($cropData['width'], $cropData['height']) && (float) $cropData['width'] > 0 && (float) $cropData['height'] > 0) {
            $rawX = (int) round((float) ($cropData['x'] ?? 0));
            $rawY = (int) round((float) ($cropData['y'] ?? 0));
            $rawW = (int) round((float) $cropData['width']);
            $rawH = (int) round((float) $cropData['height']);

            $srcX = max(0, min($origWidth - 1, $rawX));
            $srcY = max(0, min($origHeight - 1, $rawY));
            $srcW = max(1, min($origWidth - $srcX, $rawW - max(0, -$rawX)));
            $srcH = max(1, min($origHeight - $srcY, $rawH - max(0, -$rawY)));
            $hasCrop = ($srcW > 0 && $srcH > 0);
        }

        $targetWidth = $srcW;
        $targetHeight = $srcH;
        if ($maxWidth && $maxHeight && ($srcW > $maxWidth || $srcH > $maxHeight)) {
            $ratio = min($maxWidth / $srcW, $maxHeight / $srcH);
            $targetWidth = (int) max(1, round($srcW * $ratio));
            $targetHeight = (int) max(1, round($srcH * $ratio));
        }

        if ($hasCrop || $targetWidth !== $origWidth || $targetHeight !== $origHeight) {
            $dst = imagecreatetruecolor($targetWidth, $targetHeight);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
            imagefilledrectangle($dst, 0, 0, $targetWidth, $targetHeight, $transparent);

            imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, $targetWidth, $targetHeight, $srcW, $srcH);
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
