<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth-check.php';

$recent = function (string $sql) use ($pdo): array {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([user_id()]);
    return $stmt->fetchAll();
};

$reports = $recent('SELECT id, item_name, report_type, status, created_at FROM item_reports WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 5');
$claims = $recent('SELECT c.item_report_id, c.status, c.created_at, r.item_name FROM claims c JOIN item_reports r ON r.id = c.item_report_id WHERE c.claimant_user_id = ? ORDER BY c.created_at DESC, c.id DESC LIMIT 5');
$biodata = $recent('SELECT id, title, updated_at FROM biodata WHERE user_id = ? ORDER BY updated_at DESC, id DESC LIMIT 5');

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<h1>Hello, <?= e($_SESSION['name']) ?></h1>

<div class="row g-4">
    <section class="col-lg-4">
        <div class="panel h-100">
            <h2>My reports</h2>
            <?php if ($reports): ?>
                <ul class="mini-list">
                    <?php foreach ($reports as $row): ?>
                        <li>
                            <a href="<?= e(url('item.php?id=' . $row['id'])) ?>"><?= e($row['item_name']) ?></a>
                            <span><?= badge($row['report_type']) ?> <?= badge($row['status']) ?></span>
                        </li>
                    <?php endforeach ?>
                </ul>
                <a href="<?= e(url('my-reports.php')) ?>">See all reports</a>
            <?php else: ?>
                <p>You have not reported anything yet.</p>
                <a class="btn btn-primary" href="<?= e(url('report-item.php')) ?>">Report an item</a>
            <?php endif ?>
        </div>
    </section>
    <section class="col-lg-4">
        <div class="panel h-100">
            <h2>My claims</h2>
            <?php if ($claims): ?>
                <ul class="mini-list">
                    <?php foreach ($claims as $row): ?>
                        <li><span><?= e($row['item_name']) ?></span> <?= claim_badge($row['status']) ?></li>
                    <?php endforeach ?>
                </ul>
                <a href="<?= e(url('my-claims.php')) ?>">See all claims</a>
            <?php else: ?>
                <p>You have not claimed anything yet.</p>
                <a class="btn btn-outline-primary" href="<?= e(url('index.php?report_type=Found')) ?>">See found items</a>
            <?php endif ?>
        </div>
    </section>
    <section class="col-lg-4">
        <div class="panel h-100">
            <h2>My bio-data</h2>
            <?php if ($biodata): ?>
                <ul class="mini-list">
                    <?php foreach ($biodata as $row): ?>
                        <li>
                            <a href="<?= e(url('bio-data-view.php?id=' . $row['id'])) ?>"><?= e($row['title']) ?></a>
                            <span class="record-meta"><?= format_date($row['updated_at']) ?></span>
                        </li>
                    <?php endforeach ?>
                </ul>
                <a href="<?= e(url('bio-data.php')) ?>">See all bio-data</a>
            <?php else: ?>
                <p>Make a bio-data, style it and download it as a PDF.</p>
                <a class="btn btn-outline-primary" href="<?= e(url('bio-data-edit.php')) ?>">Create bio-data</a>
            <?php endif ?>
        </div>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php';
