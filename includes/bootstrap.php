<?php
// Loaded first by every page: settings, session, database and helpers.

declare(strict_types=1);

ini_set('display_errors', '0'); // Errors go to the PHP log, not to visitors.
ini_set('log_errors', '1');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Kolkata');
mb_internal_encoding('UTF-8');

define('ROOT', dirname(__DIR__));

require_once __DIR__ . '/functions.php';
require_once ROOT . '/config/db.php';

if (PHP_SAPI !== 'cli') {
    session_name('campusconnect');
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'use_strict_mode' => true,
    ]);

    set_exception_handler(function (Throwable $e): void {
        error_log((string) $e);
        if (!headers_sent()) {
            http_response_code(500);
        }
        echo 'Something went wrong on our side. Please go back and try again.';
    });

    // Re-read the account on every request, so a deleted user or a changed
    // role takes effect at once instead of at the next login.
    if (is_logged_in()) {
        $stmt = $pdo->prepare('SELECT id, name, role FROM users WHERE id = ?');
        $stmt->execute([user_id()]);
        if ($account = $stmt->fetch()) {
            $_SESSION['name'] = $account['name'];
            $_SESSION['role'] = $account['role'];
        } else {
            unset($_SESSION['user_id'], $_SESSION['name'], $_SESSION['role']);
        }
        unset($stmt, $account);
    }
}
