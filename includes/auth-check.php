<?php
// Include after bootstrap.php on any page that needs a logged-in user.

if (!is_logged_in()) {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $_SESSION['return_to'] = '/' . ltrim($_SERVER['REQUEST_URI'], '/'); // Come back here after login.
    }
    flash('warning', 'Please log in to continue.');
    redirect('login.php');
}
