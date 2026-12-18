<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/admin-check.php';
require __DIR__ . '/../includes/reports.php';

const STATUSES = ['Pending', 'Approved', 'Rejected', 'Resolved'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $id = input_id($_POST, 'id');
    $newStatus = input($_POST, 'status');

    // Approve or reject only. Closing an item is done by resolve-report.php or
    // by approving a claim, and a closed item stays closed.
    if (in_array($newStatus, ['Approved', 'Rejected'], true)) {
        $stmt = $pdo->prepare("UPDATE item_reports SET status = ? WHERE id = ? AND status <> 'Resolved'");
        $stmt->execute([$newStatus, $id]);
        $stmt->rowCount() === 1
            ? flash('success', ticket_no($id) . ' is now ' . strtolower($newStatus) . '.')
            : flash('warning', 'That report was not changed.');
    }
    $back = input($_POST, 'back');
    redirect('admin/reports.php' . (in_array($back, STATUSES, true) ? "?status=$back" : ''));
}

$status = input($_GET, 'status');
$status = in_array($status, STATUSES, true) ? $status : '';

$stmt = $pdo->prepare(
    'SELECT r.*, u.name AS reporter, u.email AS reporter_email,
            (SELECT COUNT(*) FROM claims c WHERE c.item_report_id = r.id) AS claim_count
     FROM item_reports r
     JOIN users u ON u.id = r.user_id'
    . ($status !== '' ? ' WHERE r.status = ?' : '')
    . ' ORDER BY r.created_at DESC, r.id DESC LIMIT 200'
);
$stmt->execute($status !== '' ? [$status] : []);
$reports = $stmt->fetchAll();

$adminPage = true;
$pageTitle = 'Manage reports';
require __DIR__ . '/../includes/header.php';
?>
<h1>Reports</h1>
<nav class="tabs" aria-label="Filter by status">
    <?php foreach (['' => 'All'] + array_combine(STATUSES, STATUSES) as $value => $label): ?>
        <a href="<?= e(url('admin/reports.php' . ($value ? "?status=$value" : ''))) ?>"<?= $value === $status ? ' aria-current="true"' : '' ?>><?= $label ?></a>
    <?php endforeach ?>
</nav>

<?php if (!$reports): ?>
    <div class="empty-state"><h2>No reports found</h2><p>Nothing has this status right now.</p></div>
<?php else: ?>
    <ul class="records">
        <?php foreach ($reports as $report): ?>
            <li class="record">
                <?php if ($report['photo_path']): ?>
                    <img class="record-photo" src="<?= e(url($report['photo_path'])) ?>" alt="Photo of <?= e($report['item_name']) ?>" loading="lazy">
                <?php endif ?>
                <div class="record-main">
                    <h2>
                        <a href="<?= e(url('item.php?id=' . $report['id'])) ?>"><?= e($report['item_name']) ?></a>
                        <?= badge($report['report_type']) ?> <?= badge($report['status']) ?>
                    </h2>
                    <p class="record-meta">
                        <?= ticket_no((int) $report['id']) ?> · <?= e($report['category']) ?> · <?= e($report['location']) ?> · <?= format_date($report['event_date']) ?><br>
                        Reported by <?= e($report['reporter']) ?> (<?= e($report['reporter_email']) ?>)<?= $report['claim_count'] ? ' · ' . $report['claim_count'] . ($report['claim_count'] == 1 ? ' claim' : ' claims') : '' ?>
                    </p>
                    <p class="prose"><?= nl2br(e($report['description'])) ?></p>
                </div>
                <div class="record-actions">
                    <?php if ($report['status'] !== 'Resolved'): ?>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $report['id'] ?>">
                            <input type="hidden" name="back" value="<?= e($status) ?>">
                            <?php if ($report['status'] !== 'Approved'): ?>
                                <button class="btn btn-sm btn-found" name="status" value="Approved">Approve</button>
                            <?php endif ?>
                            <?php if ($report['status'] !== 'Rejected'): ?>
                                <button class="btn btn-sm btn-outline-danger" name="status" value="Rejected">Reject</button>
                            <?php endif ?>
                        </form>
                    <?php endif ?>
                    <?php if (can_resolve_report($report)): ?>
                        <form method="post" action="<?= e(url('resolve-report.php')) ?>" data-confirm="Mark this item as returned? Pending claims will be rejected.">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $report['id'] ?>">
                            <button class="btn btn-sm btn-outline-primary">Mark resolved</button>
                        </form>
                    <?php endif ?>
                </div>
            </li>
        <?php endforeach ?>
    </ul>
<?php endif ?>
<?php require __DIR__ . '/../includes/footer.php';
