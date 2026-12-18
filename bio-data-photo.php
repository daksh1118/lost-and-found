<?php
// Sends a bio-data photo to its owner. The folder itself is closed to the web.

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth-check.php';
require __DIR__ . '/includes/biodata.php';

$data = require_own_biodata($pdo, input_id($_GET, 'id'));
$file = ROOT . '/' . $data['photo_path'];
if ($data['photo_path'] === '' || !is_file($file)) {
    not_found();
}

header('Content-Type: image/jpeg');
header('Content-Length: ' . filesize($file));
header('Cache-Control: private, no-cache');
header('X-Content-Type-Options: nosniff');
readfile($file);
