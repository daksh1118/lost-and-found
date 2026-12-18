<?php
// Rules and queries for lost/found reports.

function find_report(PDO $pdo, int $id): array|false
{
    $stmt = $pdo->prepare('SELECT * FROM item_reports WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function owns_report(array $report): bool
{
    return (int) $report['user_id'] === user_id();
}

/** Load a report the current user may change, or stop with "not found". */
function require_own_report(PDO $pdo, int $id): array
{
    $report = find_report($pdo, $id);
    if (!$report || !(owns_report($report) || is_admin())) {
        not_found();
    }
    return $report;
}

/** Students may not edit a finished report. Admins may correct any report. */
function can_edit_report(array $report): bool
{
    return is_admin() || (owns_report($report) && $report['status'] !== 'Resolved');
}

/** Owners close their own Lost reports. Found items close through a claim or an admin. */
function can_resolve_report(array $report): bool
{
    return $report['status'] === 'Approved'
        && (is_admin() || (owns_report($report) && $report['report_type'] === 'Lost'));
}

/** @return array{0: array, 1: array} cleaned values and error messages */
function validate_report(array $post): array
{
    $data = [];
    foreach (['report_type', 'item_name', 'category', 'description', 'location', 'event_date'] as $key) {
        $data[$key] = input($post, $key);
    }

    $errors = array_filter([
        'report_type' => in_array($data['report_type'], ['Lost', 'Found'], true) ? null : 'Choose Lost or Found.',
        'item_name'   => check_length($data['item_name'], 'Item name', 3, 120),
        'category'    => in_array($data['category'], CATEGORIES, true) ? null : 'Choose a category from the list.',
        'description' => check_length($data['description'], 'Description', 10, 2000),
        'location'    => check_length($data['location'], 'Location', 3, 180),
        'event_date'  => check_event_date($data['event_date']),
    ]);
    return [$data, $errors];
}

function check_event_date(string $date): ?string
{
    if (!is_valid_date($date)) {
        return 'Enter a valid date.';
    }
    if ($date > date('Y-m-d')) {
        return 'The date cannot be in the future.';
    }
    if ($date < date('Y-m-d', strtotime('-2 years'))) {
        return 'The date must be within the last two years.';
    }
    return null;
}

/** Print one item card, drawn as a lost-property tag. */
function report_card(array $report, string $footer = ''): void
{
    $link = url('item.php?id=' . $report['id']);
    ?>
    <div class="col">
        <article class="tag tag-<?= strtolower($report['report_type']) ?>">
            <div class="tag-head">
                <span class="tag-type"><?= e($report['report_type']) ?></span>
                <span class="tag-hole" aria-hidden="true"></span>
                <span class="tag-no"><?= ticket_no((int) $report['id']) ?></span>
            </div>
            <div class="tag-photo">
                <?php if ($report['photo_path']): ?>
                    <img src="<?= e(url($report['photo_path'])) ?>" alt="Photo of <?= e($report['item_name']) ?>" loading="lazy">
                <?php else: ?>
                    <span>No photo added</span>
                <?php endif ?>
            </div>
            <div class="tag-body">
                <h3 class="tag-title"><a class="stretched-link" href="<?= e($link) ?>"><?= e($report['item_name']) ?></a></h3>
                <dl class="facts">
                    <div><dt>Category</dt><dd><?= e($report['category']) ?></dd></div>
                    <div><dt>Where</dt><dd><?= e($report['location']) ?></dd></div>
                    <div><dt>When</dt><dd><?= format_date($report['event_date']) ?></dd></div>
                </dl>
                <?= $footer ?>
            </div>
        </article>
    </div>
    <?php
}
