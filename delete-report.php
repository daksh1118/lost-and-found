<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth-check.php';
require __DIR__ . '/includes/reports.php';
require __DIR__ . '/includes/upload.php';
require_post();

$report = require_own_report($pdo, input_id($_POST, 'id'));
$back = is_admin() && !owns_report($report) ? 'admin/reports.php' : 'my-reports.php';

// An approved claim is the record of who received the item, so students cannot erase it.
$stmt = $pdo->prepare("SELECT 1 FROM claims WHERE item_report_id = ? AND status = 'Approved'");
$stmt->execute([$report['id']]);
if ($stmt->fetch() && !is_admin()) {
    flash('warning', 'This item has an approved claim, so only an administrator can delete it.');
    redirect($back);
}

$pdo->prepare('DELETE FROM item_reports WHERE id = ?')->execute([$report['id']]);
delete_image($report['photo_path']);
flash('success', 'Report deleted.');
redirect($back);
