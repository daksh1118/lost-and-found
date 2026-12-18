<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth-check.php';
require __DIR__ . '/includes/biodata.php';
require __DIR__ . '/includes/biodata-render.php';

$data = require_own_biodata($pdo, input_id($_GET, 'id'));
$id = (int) $data['id'];
$photo = $data['photo_path'] !== '' ? url("bio-data-photo.php?id=$id&v=" . strtotime($data['updated_at'])) : null;
$document = render_biodata($data, find_education($pdo, $id), $photo, false);

$pageTitle = $data['title'];
require __DIR__ . '/includes/header.php';
?>
<div class="list-head">
    <div>
        <h1><?= e($data['title']) ?></h1>
        <p class="record-meta">Updated <?= format_date($data['updated_at']) ?> · Only you can see this</p>
    </div>
    <div class="button-row">
        <a class="btn btn-primary" href="<?= e(url("bio-data-pdf.php?id=$id")) ?>">Download PDF</a>
        <a class="btn btn-outline-primary" href="<?= e(url("bio-data-edit.php?id=$id")) ?>">Edit</a>
        <a class="btn btn-link" href="<?= e(url('bio-data.php')) ?>">All bio-data</a>
    </div>
</div>
<div class="sheet sheet-full"><iframe title="Bio-data of <?= e($data['full_name']) ?>" sandbox="allow-same-origin" srcdoc="<?= e($document) ?>"></iframe></div>
<?php require __DIR__ . '/includes/footer.php';
