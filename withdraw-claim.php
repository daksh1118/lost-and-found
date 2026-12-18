<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth-check.php';
require_post();

// The WHERE clause is the permission check: only your own claim, only while it is pending.
$stmt = $pdo->prepare("DELETE FROM claims WHERE id = ? AND claimant_user_id = ? AND status = 'Pending'");
$stmt->execute([input_id($_POST, 'id'), user_id()]);

if ($stmt->rowCount() === 1) {
    flash('success', 'Claim withdrawn.');
} else {
    flash('warning', 'That claim can no longer be withdrawn.');
}
redirect('my-claims.php');
