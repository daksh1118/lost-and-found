<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/form.php';
require __DIR__ . '/includes/reports.php';

$report = find_report($pdo, input_id($_GET, 'id'));
$canManage = $report && is_logged_in() && (owns_report($report) || is_admin());

// Anything that is not approved is visible only to its owner and to admins.
if (!$report || ($report['status'] !== 'Approved' && !$canManage)) {
    not_found();
}

$myClaim = false;
if (is_logged_in()) {
    $stmt = $pdo->prepare('SELECT status FROM claims WHERE item_report_id = ? AND claimant_user_id = ?');
    $stmt->execute([$report['id'], user_id()]);
    $myClaim = $stmt->fetch();
}

// claim.php sends the text and error back here if the claim was not accepted.
$claimForm = $_SESSION['claim_form'] ?? ['message' => '', 'errors' => []];
unset($_SESSION['claim_form']);

$isFound = $report['report_type'] === 'Found';
$pageTitle = $report['item_name'];
require __DIR__ . '/includes/header.php';
?>
<p><a href="<?= e(url('index.php')) ?>">Browse all items</a></p>

<div class="item-layout">
    <article class="tag tag-large tag-<?= $isFound ? 'found' : 'lost' ?>">
        <div class="tag-head">
            <span class="tag-type"><?= e($report['report_type']) ?></span>
            <span class="tag-hole" aria-hidden="true"></span>
            <span class="tag-no"><?= ticket_no((int) $report['id']) ?></span>
        </div>
        <?php if ($report['photo_path']): ?>
            <div class="tag-photo"><img src="<?= e(url($report['photo_path'])) ?>" alt="Photo of <?= e($report['item_name']) ?>"></div>
        <?php endif ?>
        <div class="tag-body">
            <h1><?= e($report['item_name']) ?></h1>
            <?php if ($canManage): ?><p><?= badge($report['status']) ?></p><?php endif ?>
            <p class="prose"><?= nl2br(e($report['description'])) ?></p>
            <dl class="facts">
                <div><dt>Category</dt><dd><?= e($report['category']) ?></dd></div>
                <div><dt>Where</dt><dd><?= e($report['location']) ?></dd></div>
                <div><dt>When</dt><dd><?= format_date($report['event_date']) ?></dd></div>
                <div><dt>Reported</dt><dd><?= format_date($report['created_at']) ?></dd></div>
            </dl>
        </div>
    </article>

    <aside class="panel" id="claim">
        <?php if ($canManage): ?>
            <h2>Manage this report</h2>
            <div class="stack">
                <?php if (can_edit_report($report)): ?>
                    <a class="btn btn-primary" href="<?= e(url('edit-report.php?id=' . $report['id'])) ?>">Edit report</a>
                <?php endif ?>
                <?php if (can_resolve_report($report)): ?>
                    <form method="post" action="<?= e(url('resolve-report.php')) ?>" data-confirm="Mark this item as returned? It will no longer be listed.">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $report['id'] ?>">
                        <button class="btn btn-outline-primary w-100">Mark as resolved</button>
                    </form>
                <?php endif ?>
                <form method="post" action="<?= e(url('delete-report.php')) ?>" data-confirm="Delete this report and its claims? This cannot be undone.">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $report['id'] ?>">
                    <button class="btn btn-outline-danger w-100">Delete report</button>
                </form>
            </div>
        <?php elseif (!$isFound): ?>
            <h2>Have you seen this?</h2>
            <p>Hand it in at the Lost &amp; Found desk, then report it as found so the owner can claim it.</p>
            <a class="btn btn-found" href="<?= e(url('report-item.php?type=Found')) ?>">I found it</a>
        <?php elseif (!is_logged_in()): ?>
            <h2>Is this yours?</h2>
            <p>Log in with your student account to claim it.</p>
            <a class="btn btn-primary" href="<?= e(url('claim.php?item_id=' . $report['id'])) ?>">Log in to claim</a>
        <?php elseif ($myClaim): ?>
            <h2>Your claim</h2>
            <p><?= badge($myClaim['status']) ?></p>
            <p>You have already claimed this item. <a href="<?= e(url('my-claims.php')) ?>">See My Claims</a></p>
        <?php else: ?>
            <h2>Is this yours?</h2>
            <form method="post" action="<?= e(url('claim.php')) ?>" data-validate>
                <?= csrf_field() ?>
                <input type="hidden" name="item_id" value="<?= $report['id'] ?>">
                <?= field('claim_message', 'How can you prove it is yours?', $claimForm['message'], $claimForm['errors'], ['type' => 'textarea', 'rows' => 5, 'hint' => 'Describe something not shown here: a mark, the contents, a serial number. Only the administrator reads this.', 'attrs' => ['required' => true, 'minlength' => 10, 'maxlength' => 1000]]) ?>
                <div class="form-actions"><button class="btn btn-primary">Submit claim</button></div>
            </form>
        <?php endif ?>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php';
