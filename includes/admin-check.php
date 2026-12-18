<?php
// Include after bootstrap.php on any page that only an administrator may use.

require __DIR__ . '/auth-check.php';

if (!is_admin()) {
    abort(403, 'Administrators only', 'Your account does not have access to this page.');
}
