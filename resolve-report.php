<?php
// Close a report because the item is back with its owner.

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth-check.php';
require __DIR__ . '/includes/reports.php';
require_post();

$report = require_own_report($pdo, input_id($_POST, 'id'));
$back = is_admin() && !owns_report($report) ? 'admin/reports.php' : 'my-reports.php';

if (!can_resolve_report($report)) {
    flash('warning', 'This report cannot be marked as resolved.');
    redirect($back);
}

$pdo->beginTransaction();
$pdo->prepare("UPDATE item_reports SET status = 'Resolved' WHERE id = ?")->execute([$report['id']]);
// Nobody can collect a closed item, so answer any claims that are still waiting.
$pdo->prepare("UPDATE claims SET status = 'Rejected', reviewed_at = NOW() WHERE item_report_id = ? AND status = 'Pending'")
    ->execute([$report['id']]);
$pdo->commit();

flash('success', 'Marked as resolved.');
redirect($back);
