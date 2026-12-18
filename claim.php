<?php
// Create a claim for a Found item. The form itself is on item.php.

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth-check.php';
require __DIR__ . '/includes/reports.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Visitors who pressed "Log in to claim" arrive here after logging in.
    $id = input_id($_GET, 'item_id');
    redirect($id ? "item.php?id=$id#claim" : 'index.php');
}
require_post();

$itemId = input_id($_POST, 'item_id');
$message = input($_POST, 'claim_message');

if (is_admin()) {
    flash('warning', 'Administrators review claims, so they cannot submit them.');
    redirect("item.php?id=$itemId");
}

$error = check_length($message, 'Your message', 10, 1000);
if ($error) {
    $_SESSION['claim_form'] = ['message' => $message, 'errors' => ['claim_message' => $error]];
    redirect("item.php?id=$itemId#claim");
}

// Lock the report so it cannot be closed between the checks and the insert.
$pdo->beginTransaction();
$stmt = $pdo->prepare('SELECT user_id, report_type, status FROM item_reports WHERE id = ? FOR UPDATE');
$stmt->execute([$itemId]);
$report = $stmt->fetch();

if (!$report || ($report['status'] !== 'Approved' && !owns_report($report))) {
    $pdo->rollBack();
    not_found();
}

$problem = match (true) {
    owns_report($report)                => 'You reported this item, so you cannot claim it.',
    $report['report_type'] !== 'Found'  => 'Only found items can be claimed.',
    default                             => null,
};
if ($problem) {
    $pdo->rollBack();
    flash('warning', $problem);
    redirect("item.php?id=$itemId");
}

try {
    $pdo->prepare('INSERT INTO claims (item_report_id, claimant_user_id, claim_message) VALUES (?, ?, ?)')
        ->execute([$itemId, user_id(), $message]);
    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    if ($e->getCode() !== '23000') {
        throw $e;
    }
    flash('warning', 'You have already claimed this item.'); // The unique key caught a repeat.
    redirect('my-claims.php');
}

flash('success', 'Claim submitted. You can follow its status here.');
redirect('my-claims.php');
