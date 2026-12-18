<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth-check.php';

$stmt = $pdo->prepare(
    'SELECT c.*, r.item_name, r.location, r.status AS item_status
     FROM claims c
     JOIN item_reports r ON r.id = c.item_report_id
     WHERE c.claimant_user_id = ?
     ORDER BY c.created_at DESC, c.id DESC'
);
$stmt->execute([user_id()]);
$claims = $stmt->fetchAll();

$pageTitle = 'My Claims';
require __DIR__ . '/includes/header.php';
?>
<h1>My Claims</h1>

<?php if (!$claims): ?>
    <div class="empty-state">
        <h2>No claims yet</h2>
        <p>If you see something of yours among the found items, open it and submit a claim.</p>
        <a class="btn btn-primary" href="<?= e(url('index.php?report_type=Found')) ?>">See found items</a>
    </div>
<?php else: ?>
    <ul class="records">
        <?php foreach ($claims as $claim): ?>
            <li class="record">
                <div class="record-main">
                    <h2>
                        <?php if ($claim['item_status'] === 'Approved'): ?>
                            <a href="<?= e(url('item.php?id=' . $claim['item_report_id'])) ?>"><?= e($claim['item_name']) ?></a>
                        <?php else: ?>
                            <?= e($claim['item_name']) ?>
                        <?php endif ?>
                        <?= claim_badge($claim['status']) ?>
                    </h2>
                    <p class="record-meta"><?= ticket_no((int) $claim['item_report_id']) ?> · Found at <?= e($claim['location']) ?> · Claimed <?= format_date($claim['created_at']) ?><?= $claim['reviewed_at'] ? ' · Reviewed ' . format_date($claim['reviewed_at']) : '' ?></p>
                    <p class="prose"><?= nl2br(e($claim['claim_message'])) ?></p>
                    <?php if ($claim['status'] === 'Approved'): ?>
                        <p class="note note-good">Collect your item from the Lost &amp; Found desk. Bring your college ID and quote <?= ticket_no((int) $claim['item_report_id']) ?>.</p>
                    <?php elseif ($claim['status'] === 'Rejected'): ?>
                        <p class="note">This claim was not accepted. If you think that is wrong, speak to the Lost &amp; Found desk.</p>
                    <?php endif ?>
                </div>
                <?php if ($claim['status'] === 'Pending'): ?>
                    <form method="post" action="<?= e(url('withdraw-claim.php')) ?>" data-confirm="Withdraw this claim?">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $claim['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger">Withdraw claim</button>
                    </form>
                <?php endif ?>
            </li>
        <?php endforeach ?>
    </ul>
<?php endif ?>
<?php require __DIR__ . '/includes/footer.php';
