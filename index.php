<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/form.php';
require __DIR__ . '/includes/reports.php';

const PER_PAGE = 12;

$q = mb_substr(input($_GET, 'q'), 0, 100);
$category = input($_GET, 'category');
$type = input($_GET, 'report_type');
$category = in_array($category, CATEGORIES, true) ? $category : '';
$type = in_array($type, ['Lost', 'Found'], true) ? $type : '';

// Add one condition per filter in use. Values always travel as placeholders.
$where = ["status = 'Approved'"];
$params = [];
if ($q !== '') {
    $where[] = '(item_name LIKE ? OR description LIKE ? OR location LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%'; // Treat % and _ as ordinary characters.
    array_push($params, $like, $like, $like);
}
if ($category !== '') {
    $where[] = 'category = ?';
    $params[] = $category;
}
if ($type !== '') {
    $where[] = 'report_type = ?';
    $params[] = $type;
}
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM item_reports WHERE $whereSql");
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();

$pages = max(1, (int) ceil($total / PER_PAGE));
$page = min(max(1, input_id($_GET, 'page')), $pages);
$offset = ($page - 1) * PER_PAGE;

$stmt = $pdo->prepare(
    "SELECT id, report_type, item_name, category, location, event_date, photo_path
     FROM item_reports WHERE $whereSql
     ORDER BY created_at DESC, id DESC
     LIMIT " . PER_PAGE . " OFFSET $offset" // Both are integers made above.
);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$filtered = $q !== '' || $category !== '' || $type !== '';

/** The current search with one value changed. */
$link = function (array $change) use ($q, $category, $type): string {
    $query = array_filter(array_merge(['q' => $q, 'category' => $category, 'report_type' => $type], $change));
    return url('index.php' . ($query ? '?' . http_build_query($query) : ''));
};

$pageTitle = 'Browse Items';
require __DIR__ . '/includes/header.php';
?>
<?php if (!$filtered && $page === 1): ?>
    <header class="poster">
        <h1 class="two-ink"><span class="ink-lost">Lost</span> <span class="ink-found">Found</span></h1>
        <div>
            <p>The campus notice board for missing things. If one of these is yours, claim it and the admin will check your details.</p>
            <div class="poster-actions">
                <a class="btn btn-lost" href="<?= e(url('report-item.php?type=Lost')) ?>">I lost something</a>
                <a class="btn btn-found" href="<?= e(url('report-item.php?type=Found')) ?>">I found something</a>
            </div>
        </div>
    </header>
<?php else: // Someone who is searching needs the results, not the poster. ?>
    <h1><?= $filtered ? 'Matching items' : 'All items' ?></h1>
<?php endif ?>

<form method="get" class="filters" role="search">
    <div class="filter-q">
        <label class="form-label" for="q">Search</label>
        <input class="form-control" type="search" id="q" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Item, place or description">
    </div>
    <div>
        <?= field('category', 'Category', $category, [], ['type' => 'select', 'options' => choices(CATEGORIES, 'All categories')]) ?>
    </div>
    <div>
        <?= field('report_type', 'Type', $type, [], ['type' => 'select', 'options' => ['' => 'All types', 'Lost' => 'Lost only', 'Found' => 'Found only']]) ?>
    </div>
    <button class="btn btn-primary">Search</button>
</form>

<div class="list-head">
    <h2><?= $filtered ? 'Results' : 'Recent items' ?></h2>
    <p><?= $total ?> <?= $total === 1 ? 'item' : 'items' ?><?php if ($filtered): ?> · <a href="<?= e(url('index.php')) ?>">Clear search</a><?php endif ?></p>
</div>

<?php if (!$reports): ?>
    <div class="empty-state">
        <h3>No reports found</h3>
        <p><?= $filtered ? 'Try a shorter word or a different category.' : 'Approved reports will appear here.' ?></p>
        <a class="btn btn-primary" href="<?= e(url('report-item.php')) ?>">Report an item</a>
    </div>
<?php else: ?>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
        <?php foreach ($reports as $report) {
            report_card($report);
        } ?>
    </div>
<?php endif ?>

<?php if ($pages > 1): ?>
    <nav class="pager" aria-label="Pages">
        <?php if ($page > 1): ?><a class="btn btn-outline-primary" href="<?= e($link(['page' => $page - 1])) ?>">Newer</a><?php endif ?>
        <span>Page <?= $page ?> of <?= $pages ?></span>
        <?php if ($page < $pages): ?><a class="btn btn-outline-primary" href="<?= e($link(['page' => $page + 1])) ?>">Older</a><?php endif ?>
    </nav>
<?php endif ?>
<?php require __DIR__ . '/includes/footer.php';
