<?php
// Turns a bio-data into one complete HTML page.
// The live preview, the saved view and the PDF all call this function, so they
// always match. Layout uses tables because Dompdf does not support flexbox.

const FONT_STACKS = [
    'Helvetica'    => 'Helvetica, Arial, sans-serif',
    'Times'        => 'Times, "Times New Roman", serif',
    'Courier'      => 'Courier, "Courier New", monospace',
    'DejaVu Sans'  => '"DejaVu Sans", sans-serif',
    'DejaVu Serif' => '"DejaVu Serif", serif',
];

/** Black or white, whichever is easier to read on the given #rrggbb colour. */
function text_on(string $color): string
{
    $light = 0;
    foreach ([1 => 0.2126, 3 => 0.7152, 5 => 0.0722] as $start => $weight) {
        $channel = hexdec(substr($color, $start, 2)) / 255;
        $light += $weight * ($channel <= 0.03928 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4);
    }
    return $light > 0.179 ? '#000000' : '#ffffff';
}

/**
 * @param string|null $photo  image address for the <img>, or null for no photo
 * @param bool        $forPdf true for Dompdf, false for the browser
 */
function render_biodata(array $data, array $education, ?string $photo, bool $forPdf): string
{
    $style = read_style($data); // Check again here, because these values go into CSS.
    $text = fn(string $key): string => nl2br(e($data[$key] ?? ''));

    $dob = is_valid_date($data['dob'] ?? '') ? date('j F Y', strtotime($data['dob'])) : '';
    $facts = array_filter([
        'Date of birth'   => e($dob),
        'Gender'          => $text('gender'),
        "Father's name"   => $text('father_name'),
        "Mother's name"   => $text('mother_name'),
        'Nationality'     => $text('nationality'),
        'Languages known' => $text('languages'),
        'Phone'           => $text('phone'),
        'Email'           => $text('email'),
        'Address'         => $text('address'),
    ], fn($value) => $value !== '');

    $photoCell = $photo === null ? ''
        : '<td class="photo-cell"><img class="photo" id="bio-photo" alt="Photo" src="' . e($photo) . '"></td>';
    $nameCell = '<td class="name-cell"><div class="doc-label">Bio-data</div>'
        . '<div class="name">' . ($text('full_name') ?: 'Your name') . '</div></td>';

    $heading = $style['heading_color'];
    $onHeading = text_on($heading);
    $size = (int) $style['font_size'];
    $align = $style['photo_position'] === 'left' ? 'right' : 'left';

    ob_start();
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= e($data['full_name'] ?? '') ?> - Bio-data</title>
<style>
<?php if (!$forPdf): // The PDF library has these fonts built in. The browser needs to be given them. ?>
@font-face { font-family: "DejaVu Sans"; src: url("<?= url('assets/fonts/DejaVuSans.ttf') ?>"); }
@font-face { font-family: "DejaVu Sans"; font-weight: bold; src: url("<?= url('assets/fonts/DejaVuSans-Bold.ttf') ?>"); }
@font-face { font-family: "DejaVu Serif"; src: url("<?= url('assets/fonts/DejaVuSerif.ttf') ?>"); }
@font-face { font-family: "DejaVu Serif"; font-weight: bold; src: url("<?= url('assets/fonts/DejaVuSerif-Bold.ttf') ?>"); }
html { background: #fff; }
body { width: 698px; min-height: 1027px; padding: 48px; }
<?php endif ?>
@page { size: A4 portrait; margin: 48px; }
body { margin: 0; font-family: <?= FONT_STACKS[$style['font_family']] ?>; font-size: <?= $size ?>pt;
       line-height: <?= $style['line_spacing'] ?>; color: <?= $style['text_color'] ?>; }
table { width: 100%; border-collapse: collapse; }
td, th { vertical-align: top; text-align: left; padding: 0; }
.photo { width: 118px; height: auto; }
.photo-cell { width: 118px; }
.name { font-size: <?= round($size * 2.1, 1) ?>pt; font-weight: bold; line-height: 1.2; }
.name-cell { text-align: <?= $align ?>; vertical-align: middle; word-wrap: break-word; }
h2 { font-size: <?= round($size * 1.2, 1) ?>pt; line-height: 1.3; color: <?= $heading ?>; margin: 22px 0 8px; page-break-after: avoid; }
p { margin: 0; }
.label { width: 170px; font-weight: bold; }
.facts td { padding: 3px 0; word-wrap: break-word; }
.edu { table-layout: fixed; }
.edu th, .edu td { padding: 5px 8px; word-wrap: break-word; }
tr { page-break-inside: avoid; }

<?php if ($style['template'] === 'classic'): ?>
.head { border-bottom: 3px double <?= $heading ?>; }
.head td { padding-bottom: 14px; }
.name, .doc-label { color: <?= $heading ?>; }
.doc-label { font-size: <?= round($size * 1.1, 1) ?>pt; }
.photo { border: 1px solid <?= $heading ?>; padding: 3px; width: 110px; }
h2 { border-bottom: 1px solid <?= $heading ?>; padding-bottom: 3px; }
.edu th, .edu td { border: 1px solid <?= $heading ?>; }
<?php elseif ($style['template'] === 'modern'): ?>
.head { background: <?= $heading ?>; }
.head td { color: <?= $onHeading ?>; padding: 20px; }
.photo { border: 3px solid <?= $onHeading ?>; width: 112px; }
h2 { border-left: 6px solid <?= $heading ?>; padding-left: 10px; }
.edu-head { background: <?= $heading ?>; }
.edu th { color: <?= $onHeading ?>; }
.edu td { border-bottom: 1px solid #cccccc; }
<?php else: ?>
.doc-label { display: none; }
.name { font-weight: normal; font-size: <?= round($size * 2.6, 1) ?>pt; color: <?= $heading ?>; }
h2 { font-weight: normal; margin-top: 28px; }
.label { font-weight: normal; color: <?= $heading ?>; }
.edu th { font-weight: normal; color: <?= $heading ?>; border-bottom: 1px solid <?= $heading ?>; }
.edu th, .edu td { padding-left: 0; }
<?php endif ?>
</style>
</head>
<body>
<table class="head"><tr><?= $style['photo_position'] === 'left' ? $photoCell . $nameCell : $nameCell . $photoCell ?></tr></table>

<?php if (($data['objective'] ?? '') !== ''): ?><h2>Objective</h2><p><?= $text('objective') ?></p><?php endif ?>

<h2>Personal details</h2>
<table class="facts">
<?php foreach ($facts as $label => $value): ?>
<tr><td class="label"><?= e($label) ?></td><td><?= $value ?></td></tr>
<?php endforeach ?>
</table>

<?php if ($education): ?>
<h2>Education</h2>
<table class="edu">
<tr class="edu-head"><th style="width:24%">Qualification</th><th style="width:31%">Institution</th><th style="width:20%">Board / University</th><th style="width:12%">Year</th><th style="width:13%">Score</th></tr>
<?php foreach ($education as $row): ?>
<tr><?php foreach (EDUCATION_FIELDS as $key): ?><td><?= e($row[$key]) ?></td><?php endforeach ?></tr>
<?php endforeach ?>
</table>
<?php endif ?>

<?php foreach (['skills' => 'Skills', 'experience' => 'Projects and experience', 'hobbies' => 'Hobbies and interests'] as $key => $label): ?>
<?php if (($data[$key] ?? '') !== ''): ?><h2><?= $label ?></h2><p><?= $text($key) ?></p><?php endif ?>
<?php endforeach ?>
</body>
</html>
    <?php
    return trim(ob_get_clean());
}
