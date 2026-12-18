<?php
// Returns the bio-data as HTML for the live preview. Nothing is saved.

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth-check.php';
require __DIR__ . '/includes/biodata.php';
require __DIR__ . '/includes/biodata-render.php';
require_post();

$photo = null;
if (input($_POST, 'new_photo') === '1') {
    // The browser already has this file, so it swaps the picture in by itself.
    $photo = 'data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==';
} elseif (!isset($_POST['remove_photo']) && ($id = input_id($_POST, 'id'))) {
    $saved = require_own_biodata($pdo, $id);
    $photo = $saved['photo_path'] !== '' ? url("bio-data-photo.php?id=$id") : null;
}

header('Content-Type: text/html; charset=utf-8');
echo render_biodata(read_biodata($_POST), read_education($_POST), $photo, false);
