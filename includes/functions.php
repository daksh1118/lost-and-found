<?php
// Small helpers shared by all pages.

const CATEGORIES = [
    'Electronics',
    'ID Cards & Documents',
    'Keys',
    'Bags & Wallets',
    'Books & Stationery',
    'Clothing & Accessories',
    'Bottles & Lunch Boxes',
    'Sports Equipment',
    'Other',
];

// ------------------------------------------------------------ Output and URLs

/** Escape text for HTML. Used for every value that came from a user. */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build a link that works from any folder, e.g. url('item.php?id=3'). */
function url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $base = preg_replace('#/admin$#', '', $base);
        $base = rtrim($base, '/') . '/';
    }
    return $base . $path;
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function format_date(string $date): string
{
    return date('j M Y', strtotime($date));
}

function ticket_no(int $id): string
{
    return 'No. ' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}

function badge(string $label): string
{
    return '<span class="badge badge-' . strtolower($label) . '">' . e($label) . '</span>';
}

/** Claim status with two dots that touch, overlap or sit apart. */
function claim_badge(string $status): string
{
    return '<span class="claim-status"><span class="match match-' . strtolower($status) . '" aria-hidden="true"></span>'
        . badge($status) . '</span>';
}

// --------------------------------------------------------------------- Input

/** Read one text field from $_POST or $_GET. Arrays and broken text become ''. */
function input(array $source, string $key): string
{
    $value = $source[$key] ?? '';
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        return '';
    }
    // Normalise line breaks and drop control characters other than newline and tab.
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    return trim(preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/', '', $value));
}

/** Read a positive whole number such as a record id, or 0 if it is not one. */
function input_id(array $source, string $key): int
{
    $id = filter_var($source[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return is_int($id) ? $id : 0;
}

/** Check a Y-m-d date. Rejects impossible dates such as 2026-02-30. */
function is_valid_date(string $value): bool
{
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

/** Length check that returns an error message, or null when the text is fine. */
function check_length(string $value, string $label, int $min, int $max): ?string
{
    $length = mb_strlen($value);
    if ($length === 0 && $min > 0) {
        return "$label is required.";
    }
    if ($length < $min) {
        return "$label must be at least $min characters.";
    }
    if ($length > $max) {
        return "$label must be $max characters or fewer.";
    }
    return null;
}

// ---------------------------------------------------------------------- CSRF

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

/** Stop the request unless it is a POST carrying this session's token. */
function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        abort(405, 'This action needs a form', 'Please use the button on the page instead of opening this address directly.');
    }
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        abort(403, 'This form has expired', 'Go back, reload the page and submit it again. This can also happen if an upload was far too large.');
    }
}

// ------------------------------------------------------------ Flash messages

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// -------------------------------------------------------------- Users, errors

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function is_admin(): bool
{
    return ($_SESSION['role'] ?? '') === 'admin';
}

function user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

/** Start a fresh session for a user who has just proved who they are. */
function log_in(array $user): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf']); // A new login gets a new token.
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['role'] = $user['role'];
}

/** Show an error page and stop. */
function abort(int $code, string $title, string $message): never
{
    http_response_code($code);
    $pageTitle = $title;
    require ROOT . '/includes/header.php';
    echo '<div class="empty-state"><h1>' . e($title) . '</h1><p>' . e($message) . '</p>'
        . '<a class="btn btn-primary" href="' . e(url('index.php')) . '">Go to Browse Items</a></div>';
    require ROOT . '/includes/footer.php';
    exit;
}

function not_found(): never
{
    abort(404, 'We could not find that', 'It may have been removed, or it may not be visible to your account.');
}
