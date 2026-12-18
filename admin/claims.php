<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/admin-check.php';

const STATUSES = ['Pending', 'Approved', 'Rejected'];

/** Review one pending claim. Returns the message to show. */
function review_claim(PDO $pdo, int $claimId, string $decision): array
{
    $stmt = $pdo->prepare('SELECT item_report_id FROM claims WHERE id = ?');
    $stmt->execute([$claimId]);
    $itemId = $stmt->fetchColumn();

    // Everything below succeeds together or not at all. The item is locked
    // first, so two admins cannot give the same item to two students.
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT status FROM item_reports WHERE id = ? FOR UPDATE');
    $stmt->execute([$itemId]);
    $itemStatus = $stmt->fetchColumn();

    if ($decision === 'Approved' && $itemStatus !== 'Approved') {
        $pdo->rollBack();
        return ['warning', 'This item is not listed right now, so a claim on it cannot be approved.'];
    }

    $stmt = $pdo->prepare("UPDATE claims SET status = ?, reviewed_at = NOW() WHERE id = ? AND status = 'Pending'");
    $stmt->execute([$decision, $claimId]);
    if ($stmt->rowCount() !== 1) {
        $pdo->rollBack();
        return ['warning', 'That claim has already been reviewed or withdrawn.'];
    }

    if ($decision === 'Approved') {
        $pdo->prepare("UPDATE claims SET status = 'Rejected', reviewed_at = NOW() WHERE item_report_id = ? AND status = 'Pending'")
            ->execute([$itemId]);
        $pdo->prepare("UPDATE item_reports SET status = 'Resolved' WHERE id = ?")->execute([$itemId]);
    }
    $pdo->commit();

    return ['success', $decision === 'Approved'
        ? 'Claim approved. The item is marked as resolved and other claims on it were rejected.'
        : 'Claim rejected.'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $decision = input($_POST, 'decision');
    if (in_array($decision, ['Approved', 'Rejected'], true)) {
        flash(...review_claim($pdo, input_id($_POST, 'id'), $decision));
    }
    $back = input($_POST, 'back');
    redirect('admin/claims.php' . (in_array($back, STATUSES, true) ? "?status=$back" : ''));
}

$status = input($_GET, 'status');
$status = in_array($status, STATUSES, true) ? $status : '';

$stmt = $pdo->prepare(
    'SELECT c.*, r.item_name, r.description, r.location, r.status AS item_status,
            u.name AS claimant, u.email AS claimant_email
     FROM claims c
     JOIN item_reports r ON r.id = c.item_report_id
     JOIN users u ON u.id = c.claimant_user_id'
    . ($status !== '' ? ' WHERE c.status = ?' : '')
    . ' ORDER BY c.created_at DESC, c.id DESC LIMIT 200'
);
$stmt->execute($status !== '' ? [$status] : []);
$claims = $stmt->fetchAll();

$adminPage = true;
$pageTitle = 'Manage claims';
require __DIR__ . '/../includes/header.php';
?>
<h1>Claims</h1>
<nav class="tabs" aria-label="Filter by status">
    <?php foreach (['' => 'All'] + array_combine(STATUSES, STATUSES) as $value => $label): ?>
        <a href="<?= e(url('admin/claims.php' . ($value ? "?status=$value" : ''))) ?>"<?= $value === $status ? ' aria-current="true"' : '' ?>><?= $label ?></a>
    <?php endforeach ?>
</nav>

<?php if (!$claims): ?>
    <div class="empty-state"><h2>No claims found</h2><p>Nothing has this status right now.</p></div>
<?php else: ?>
    <ul class="records">
        <?php foreach ($claims as $claim): ?>
            <li class="record">
                <div class="record-main">
                    <h2>
                        <a href="<?= e(url('item.php?id=' . $claim['item_report_id'])) ?>"><?= e($claim['item_name']) ?></a>
                        <?= claim_badge($claim['status']) ?>
                    </h2>
                    <p class="record-meta">
                        <?= ticket_no((int) $claim['item_report_id']) ?> · Found at <?= e($claim['location']) ?><br>
                        Claimed by <?= e($claim['claimant']) ?> (<?= e($claim['claimant_email']) ?>) on <?= format_date($claim['created_at']) ?><?= $claim['reviewed_at'] ? ' · Reviewed ' . format_date($claim['reviewed_at']) : '' ?>
                    </p>
                    <div class="compare">
                        <div><h3>The report says</h3><p class="prose"><?= nl2br(e($claim['description'])) ?></p></div>
                        <div><h3>The student says</h3><p class="prose"><?= nl2br(e($claim['claim_message'])) ?></p></div>
                    </div>
                </div>
                <?php if ($claim['status'] === 'Pending'): ?>
                    <div class="record-actions">
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $claim['id'] ?>">
                            <input type="hidden" name="back" value="<?= e($status) ?>">
                            <button class="btn btn-sm btn-found" name="decision" value="Approved" data-confirm="Approve this claim? The item will be closed and other claims on it rejected.">Approve</button>
                            <button class="btn btn-sm btn-outline-danger" name="decision" value="Rejected">Reject</button>
                        </form>
                    </div>
                <?php endif ?>
            </li>
        <?php endforeach ?>
    </ul>
<?php endif ?>
<?php require __DIR__ . '/../includes/footer.php';
