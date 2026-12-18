<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth-check.php';
require __DIR__ . '/includes/form.php';
require __DIR__ . '/includes/reports.php';
require __DIR__ . '/includes/upload.php';

$report = require_own_report($pdo, input_id($_GET, 'id'));
if (!can_edit_report($report)) {
    flash('warning', 'This report is closed, so it can no longer be edited.');
    redirect('my-reports.php');
}

$data = $report;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    [$data, $errors] = validate_report($_POST);

    // Claims only make sense on Found items, so the type is fixed once one exists.
    if (!isset($errors['report_type']) && $data['report_type'] !== $report['report_type']) {
        $stmt = $pdo->prepare('SELECT 1 FROM claims WHERE item_report_id = ? LIMIT 1');
        $stmt->execute([$report['id']]);
        if ($stmt->fetch()) {
            $errors['report_type'] = 'Someone has claimed this item, so its type cannot change.';
        }
    }

    $photo = ['path' => null, 'error' => null];
    if (!$errors) {
        $photo = save_image($_FILES['photo'] ?? null, 'items');
        if ($photo['error']) {
            $errors['photo'] = $photo['error'];
        }
    }

    if (!$errors) {
        $newPhoto = $photo['path'] ?? (isset($_POST['remove_photo']) ? null : $report['photo_path']);
        // A student's change must be checked again. An admin's change is already trusted.
        $status = is_admin() ? $report['status'] : 'Pending';

        // Repeat the status check inside the UPDATE, in case the report was
        // closed while this form was open.
        $stmt = $pdo->prepare(
            'UPDATE item_reports
             SET report_type = ?, item_name = ?, category = ?, description = ?,
                 location = ?, event_date = ?, photo_path = ?, status = ?
             WHERE id = ? AND status = ?'
        );
        $stmt->execute([
            $data['report_type'], $data['item_name'], $data['category'], $data['description'],
            $data['location'], $data['event_date'], $newPhoto, $status,
            $report['id'], $report['status'],
        ]);

        $now = find_report($pdo, (int) $report['id']);
        if ($stmt->rowCount() === 0 && (!$now || $now['status'] !== $report['status'])) {
            delete_image($photo['path']);
            flash('warning', 'This report changed while you were editing it. Please check it and try again.');
        } else {
            if ($newPhoto !== $report['photo_path']) {
                delete_image($report['photo_path']);
            }
            flash('success', is_admin() ? 'Report updated.' : 'Report updated. It will be visible again once an administrator approves it.');
        }
        redirect(is_admin() && !owns_report($report) ? 'admin/reports.php' : 'my-reports.php');
    }
}

$submitLabel = 'Save changes';
$currentPhoto = $report['photo_path'];
$cancelUrl = url('item.php?id=' . $report['id']);

$pageTitle = 'Edit report';
require __DIR__ . '/includes/header.php';
?>
<div class="medium">
    <h1>Edit report</h1>
    <?php if (!is_admin() && $report['status'] === 'Approved'): ?>
        <p class="lead-text">Saving a change hides the report until an administrator approves it again.</p>
    <?php endif ?>
    <?= error_summary($errors) ?>
    <?php require __DIR__ . '/includes/report-form.php' ?>
</div>
<?php require __DIR__ . '/includes/footer.php';
