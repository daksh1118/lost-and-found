<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/admin-check.php';

$reportCounts = $pdo->query('SELECT status, COUNT(*) FROM item_reports GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$pendingClaims = (int) $pdo->query("SELECT COUNT(*) FROM claims WHERE status = 'Pending'")->fetchColumn();
$students = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();

$pendingReports = $pdo->query(
    "SELECT r.id, r.item_name, r.report_type, r.created_at, u.name
     FROM item_reports r JOIN users u ON u.id = r.user_id
     WHERE r.status = 'Pending' ORDER BY r.created_at, r.id LIMIT 5"
)->fetchAll();
$waitingClaims = $pdo->query(
    "SELECT r.item_name, u.name, c.created_at
     FROM claims c
     JOIN item_reports r ON r.id = c.item_report_id
     JOIN users u ON u.id = c.claimant_user_id
     WHERE c.status = 'Pending' ORDER BY c.created_at, c.id LIMIT 5"
)->fetchAll();

$stats = [
    ['Reports to review', $reportCounts['Pending'] ?? 0, 'admin/reports.php?status=Pending'],
    ['Claims to review', $pendingClaims, 'admin/claims.php?status=Pending'],
    ['Items listed now', $reportCounts['Approved'] ?? 0, 'admin/reports.php?status=Approved'],
    ['Items returned', $reportCounts['Resolved'] ?? 0, 'admin/reports.php?status=Resolved'],
];

$adminPage = true;
$pageTitle = 'Admin overview';
require __DIR__ . '/../includes/header.php';
?>
<h1>Overview</h1>
<div class="stats">
    <?php foreach ($stats as [$label, $count, $path]): ?>
        <a class="stat" href="<?= e(url($path)) ?>"><strong><?= (int) $count ?></strong><span><?= e($label) ?></span></a>
    <?php endforeach ?>
</div>
<p class="record-meta"><?= $students ?> registered <?= $students === 1 ? 'student' : 'students' ?></p>

<div class="row g-4">
    <section class="col-lg-6">
        <div class="panel h-100">
            <h2>Oldest reports waiting</h2>
            <?php if ($pendingReports): ?>
                <ul class="mini-list">
                    <?php foreach ($pendingReports as $row): ?>
                        <li>
                            <a href="<?= e(url('item.php?id=' . $row['id'])) ?>"><?= e($row['item_name']) ?></a>
                            <span><?= badge($row['report_type']) ?> <span class="record-meta"><?= e($row['name']) ?>, <?= format_date($row['created_at']) ?></span></span>
                        </li>
                    <?php endforeach ?>
                </ul>
                <a class="btn btn-primary" href="<?= e(url('admin/reports.php?status=Pending')) ?>">Review reports</a>
            <?php else: ?>
                <p>No reports are waiting.</p>
            <?php endif ?>
        </div>
    </section>
    <section class="col-lg-6">
        <div class="panel h-100">
            <h2>Oldest claims waiting</h2>
            <?php if ($waitingClaims): ?>
                <ul class="mini-list">
                    <?php foreach ($waitingClaims as $row): ?>
                        <li>
                            <span><?= e($row['item_name']) ?></span>
                            <span class="record-meta"><?= e($row['name']) ?>, <?= format_date($row['created_at']) ?></span>
                        </li>
                    <?php endforeach ?>
                </ul>
                <a class="btn btn-primary" href="<?= e(url('admin/claims.php?status=Pending')) ?>">Review claims</a>
            <?php else: ?>
                <p>No claims are waiting.</p>
            <?php endif ?>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php';
