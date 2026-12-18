<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth-check.php';
require __DIR__ . '/includes/reports.php';

$stmt = $pdo->prepare('SELECT * FROM item_reports WHERE user_id = ? ORDER BY created_at DESC, id DESC');
$stmt->execute([user_id()]);
$reports = $stmt->fetchAll();

$pageTitle = 'My Reports';
require __DIR__ . '/includes/header.php';
?>
<div class="list-head">
    <h1>My Reports</h1>
    <a class="btn btn-primary" href="<?= e(url('report-item.php')) ?>">Report an item</a>
</div>

<?php if (!$reports): ?>
    <div class="empty-state">
        <h2>No reports yet</h2>
        <p>When you report a lost or found item, you can follow it here.</p>
    </div>
<?php else: ?>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
        <?php foreach ($reports as $report) {
            report_card($report, '<p class="notice-status">' . badge($report['status']) . '</p>');
        } ?>
    </div>
<?php endif ?>
<?php require __DIR__ . '/includes/footer.php';
