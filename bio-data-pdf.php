<?php
// Builds the bio-data PDF and sends it as a download.

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth-check.php';
require __DIR__ . '/includes/biodata.php';
require __DIR__ . '/includes/biodata-render.php';
require __DIR__ . '/lib/dompdf/autoload.inc.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$data = require_own_biodata($pdo, input_id($_GET, 'id'));

// The photo goes inside the HTML, so Dompdf needs no access to files or the network.
$photo = null;
$file = ROOT . '/' . $data['photo_path'];
if ($data['photo_path'] !== '' && is_file($file)) {
    $photo = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($file));
}

$options = new Options();
$options->setIsRemoteEnabled(false);
$options->setIsPhpEnabled(false);
$options->setIsJavascriptEnabled(false);
$options->setIsFontSubsettingEnabled(true);
$options->setFontHeightRatio(1.0); // Same line height as a browser, so the preview matches.
$options->setTempDir(sys_get_temp_dir());
$options->setFontCache(sys_get_temp_dir());

$pdf = new Dompdf($options);
$pdf->setPaper('A4');
$pdf->loadHtml(render_biodata($data, find_education($pdo, (int) $data['id']), $photo, true), 'UTF-8');
$pdf->render();
$pdf->addInfo('Title', $data['full_name'] . ' - Bio-data');

$name = trim(preg_replace('/[^A-Za-z0-9]+/', '-', $data['full_name']), '-') ?: 'student';
header('Cache-Control: private, no-store');
$pdf->stream("$name-bio-data.pdf", ['Attachment' => true]);
