<?php
// Image uploads for reports and bio-data.

const MAX_UPLOAD_BYTES = 2 * 1024 * 1024;
const MAX_PIXELS = 24_000_000;  // Stops a tiny file from unpacking into a huge image.
const MAX_SIDE = 1400;          // Saved photos are scaled down to this.

/**
 * Validate an uploaded image and save a clean JPEG copy of it.
 *
 * The file is decoded and written again with GD, so anything hidden in the
 * original (scripts, GPS location) is not stored. The name is random.
 *
 * @return array{path: ?string, error: ?string} both null if no file was sent
 */
function save_image(?array $file, string $folder): array
{
    $fail = fn(string $message): array => ['path' => null, 'error' => $message];

    if ($file === null || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'error' => null];
    }
    if (is_array($file['error'])) {
        return $fail('Please choose one photo.');
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
        || $file['size'] > MAX_UPLOAD_BYTES) {
        return $fail('The photo must be 2 MB or smaller.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return $fail('The photo did not upload properly. Please try again.');
    }

    // Look at the file's real contents, not its name or the browser's claim.
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $size = @getimagesize($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || $size === false) {
        return $fail('Please choose a JPEG, PNG or WebP image.');
    }
    [$width, $height] = $size;
    if ($width < 1 || $height < 1 || $width * $height > MAX_PIXELS) {
        return $fail('That image is too large in dimensions. Please use a smaller one.');
    }

    $source = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
        'image/png'  => @imagecreatefrompng($file['tmp_name']),
        'image/webp' => @imagecreatefromwebp($file['tmp_name']),
    };
    if ($source === false) {
        return $fail('That image could not be read. Please try another one.');
    }

    // Phone photos store rotation separately; apply it because re-saving drops it.
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($file['tmp_name']) ?: [];
        $turn = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
        if ($turn !== 0) {
            $source = imagerotate($source, $turn, 0);
            $width = imagesx($source);
            $height = imagesy($source);
        }
    }

    $scale = min(1, MAX_SIDE / max($width, $height));
    $newWidth = max(1, (int) round($width * $scale));
    $newHeight = max(1, (int) round($height * $scale));
    $clean = imagecreatetruecolor($newWidth, $newHeight);
    imagefill($clean, 0, 0, imagecolorallocate($clean, 255, 255, 255)); // Transparent areas become white.
    imagecopyresampled($clean, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

    $path = "uploads/$folder/" . bin2hex(random_bytes(16)) . '.jpg';
    if (!imagejpeg($clean, ROOT . '/' . $path, 85)) {
        error_log("Could not write $path");
        return $fail('The photo could not be saved. Please try again.');
    }
    return ['path' => $path, 'error' => null];
}

/** Delete a photo that save_image() created. Anything else is ignored. */
function delete_image(?string $path): void
{
    if ($path !== null && preg_match('#^uploads/(items|biodata)/[0-9a-f]{32}\.jpg$#', $path)) {
        @unlink(ROOT . '/' . $path);
    }
}
