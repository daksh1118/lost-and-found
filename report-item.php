<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth-check.php';
require __DIR__ . '/includes/form.php';
require __DIR__ . '/includes/reports.php';
require __DIR__ . '/includes/upload.php';

$data = [
    'report_type' => input($_GET, 'type'),
    'item_name' => '', 'category' => '', 'description' => '', 'location' => '',
    'event_date' => date('Y-m-d'),
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    [$data, $errors] = validate_report($_POST);

    $photo = ['path' => null, 'error' => null];
    if (!$errors) { // Save the photo only when everything else is fine.
        $photo = save_image($_FILES['photo'] ?? null, 'items');
        if ($photo['error']) {
            $errors['photo'] = $photo['error'];
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO item_reports
                (user_id, report_type, item_name, category, description, location, event_date, photo_path)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        try {
            $stmt->execute([
                user_id(), $data['report_type'], $data['item_name'], $data['category'],
                $data['description'], $data['location'], $data['event_date'], $photo['path'],
            ]);
        } catch (PDOException $e) {
            delete_image($photo['path']); // Do not leave a photo without a report.
            throw $e;
        }
        flash('success', 'Thanks. Your report is waiting for an administrator to approve it.');
        redirect('my-reports.php');
    }

    if (($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE && !isset($errors['photo'])) {
        $errors['photo'] = 'Please choose your photo again. Browsers clear it when a form is returned.';
    }
}

$submitLabel = 'Submit report';
$currentPhoto = null;
$cancelUrl = url('index.php');

$pageTitle = 'Report Item';
require __DIR__ . '/includes/header.php';
?>
<div class="medium">
    <h1>Report an item</h1>
    <p class="lead-text">An administrator checks each report before it appears on the site.</p>
    <?= error_summary($errors) ?>
    <?php require __DIR__ . '/includes/report-form.php' ?>
</div>
<?php require __DIR__ . '/includes/footer.php';
