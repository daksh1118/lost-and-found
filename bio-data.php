<?php
// List the user's bio-data. Also handles the Duplicate and Delete buttons.

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth-check.php';
require __DIR__ . '/includes/biodata.php';
require __DIR__ . '/includes/upload.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $item = require_own_biodata($pdo, input_id($_POST, 'id'));
    $id = (int) $item['id'];

    if (input($_POST, 'action') === 'delete') {
        $pdo->prepare('DELETE FROM biodata WHERE id = ? AND user_id = ?')->execute([$id, user_id()]);
        delete_image($item['photo_path']);
        flash('success', 'Bio-data deleted.');
    } elseif (input($_POST, 'action') === 'duplicate') {
        // Give the copy its own photo file, so deleting one does not break the other.
        $photo = null;
        if ($item['photo_path'] !== '') {
            $photo = 'uploads/biodata/' . bin2hex(random_bytes(16)) . '.jpg';
            if (!@copy(ROOT . '/' . $item['photo_path'], ROOT . '/' . $photo)) {
                $photo = null;
            }
        }
        $item['title'] = mb_substr($item['title'], 0, 93) . ' (copy)';
        save_biodata($pdo, 0, $item, find_education($pdo, $id), $photo);
        flash('success', 'Copy created.');
    }
    redirect('bio-data.php');
}

$stmt = $pdo->prepare('SELECT id, title, full_name, template, updated_at FROM biodata WHERE user_id = ? ORDER BY updated_at DESC, id DESC');
$stmt->execute([user_id()]);
$items = $stmt->fetchAll();

$pageTitle = 'Bio-data';
require __DIR__ . '/includes/header.php';
?>
<div class="list-head">
    <div>
        <h1>Bio-data</h1>
        <p class="lead-text">Only you can see these. Keep different versions for different uses.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('bio-data-edit.php')) ?>">Create bio-data</a>
</div>

<?php if (!$items): ?>
    <div class="empty-state">
        <h2>No bio-data yet</h2>
        <p>Fill in one form, pick a style, and download it as a PDF.</p>
    </div>
<?php else: ?>
    <ul class="records">
        <?php foreach ($items as $item): ?>
            <li class="record">
                <div class="record-main">
                    <h2><a href="<?= e(url('bio-data-view.php?id=' . $item['id'])) ?>"><?= e($item['title']) ?></a></h2>
                    <p class="record-meta"><?= e($item['full_name']) ?> · <?= e(TEMPLATES[$item['template']] ?? '') ?> template · Updated <?= format_date($item['updated_at']) ?></p>
                </div>
                <div class="record-actions">
                    <a class="btn btn-sm btn-primary" href="<?= e(url('bio-data-pdf.php?id=' . $item['id'])) ?>">Download PDF</a>
                    <a class="btn btn-sm btn-outline-primary" href="<?= e(url('bio-data-edit.php?id=' . $item['id'])) ?>">Edit</a>
                    <form method="post">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $item['id'] ?>">
                        <button class="btn btn-sm btn-outline-primary" name="action" value="duplicate">Duplicate</button>
                        <button class="btn btn-sm btn-outline-danger" name="action" value="delete" data-confirm="Delete this bio-data? This cannot be undone.">Delete</button>
                    </form>
                </div>
            </li>
        <?php endforeach ?>
    </ul>
<?php endif ?>
<?php require __DIR__ . '/includes/footer.php';
