<?php
declare(strict_types=1);

namespace Park;

/** The photo of the responsible adult that family events ask for. */
final class Photo
{
    private const LIMIT = 1_000_000;

    /** @return array{mime: string, data: string}|null */
    public static function fromRequest(bool $isDemo): ?array
    {
        if ($isDemo && !empty($_POST['sample_photo'])) {
            return Demo::samplePhoto();
        }
        // The page shrinks photos first, which also strips where they were taken.
        $sent = $_POST['photo_data'] ?? '';
        if (is_string($sent) && str_starts_with($sent, 'data:image/jpeg;base64,')) {
            return self::check((string) base64_decode(substr($sent, 23), true));
        }
        $file = $_FILES['photo'] ?? null;
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new Problem('The photo did not arrive. Please try a smaller one.');
        }
        return self::check((string) file_get_contents($file['tmp_name']));
    }

    public static function check(string $bytes): array
    {
        if (strlen($bytes) > self::LIMIT) {
            throw new Problem('That photo is too large. Please use one under 1 MB.');
        }
        $info = $bytes === '' ? false : @getimagesizefromstring($bytes);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new Problem('That file is not a photo. Use a JPG, PNG or WebP.');
        }
        return ['mime' => $info['mime'], 'data' => $bytes];
    }

    public static function send(array $photo): never
    {
        header('Cache-Control: private, no-store');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'");
        if ($photo['mime'] === 'sample') {
            header('Content-Type: image/svg+xml');
            echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120"><rect width="120" height="120" fill="#dbe7e4"/>'
                . '<circle cx="60" cy="48" r="22" fill="#3f6f66"/><path d="M16 120a44 40 0 0 1 88 0z" fill="#3f6f66"/></svg>';
        } else {
            header('Content-Type: ' . $photo['mime']);
            echo $photo['data'];
        }
        exit;
    }
}
