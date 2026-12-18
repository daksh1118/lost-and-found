<?php
// Page top and navigation. Set $pageTitle before including it.
// Set $adminPage = true on admin pages for the dark navigation bar.

$adminPage ??= false;
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$links = $adminPage
    ? ['admin/dashboard.php' => 'Overview', 'admin/reports.php' => 'Reports', 'admin/claims.php' => 'Claims', 'index.php' => 'Back to site']
    : ['index.php' => 'Browse Items', 'report-item.php' => 'Report Item', 'my-reports.php' => 'My Reports', 'my-claims.php' => 'My Claims', 'bio-data.php' => 'Bio-data'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Home') ?> | CampusConnect</title>
    <link rel="icon" href="<?= e(url('assets/images/mark.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(url('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body<?= $adminPage ? ' class="is-admin"' : '' ?>>
<a class="skip-link" href="#main">Skip to content</a>
<nav class="navbar navbar-expand-lg site-nav"<?= $adminPage ? ' data-bs-theme="dark"' : '' ?> aria-label="Main">
    <div class="container">
        <a class="navbar-brand" href="<?= e(url($adminPage ? 'admin/dashboard.php' : 'index.php')) ?>">
            <img src="<?= e(url('assets/images/mark.svg')) ?>" width="48" height="32" alt="">CampusConnect<?= $adminPage ? ' <small>Admin</small>' : '' ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"
                aria-controls="nav" aria-expanded="false" aria-label="Open menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav me-auto">
                <?php foreach ($links as $path => $label):
                    $active = basename($path) === $currentPage && str_starts_with($path, 'admin/') === $adminPage; ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $active ? ' active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?>
                           href="<?= e(url($path)) ?>"><?= $label ?></a>
                    </li>
                <?php endforeach ?>
            </ul>
            <ul class="navbar-nav align-items-lg-center">
                <?php if (is_logged_in()): ?>
                    <?php if (is_admin() && !$adminPage): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= e(url('admin/dashboard.php')) ?>">Admin</a></li>
                    <?php endif ?>
                    <li class="nav-item">
                        <a class="nav-link nav-name<?= $currentPage === 'dashboard.php' && !$adminPage ? ' active' : '' ?>"
                           href="<?= e(url('dashboard.php')) ?>"><?= e($_SESSION['name']) ?></a>
                    </li>
                    <li class="nav-item">
                        <form method="post" action="<?= e(url('logout.php')) ?>">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm btn-nav">Log out</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('login.php')) ?>">Log in</a></li>
                    <li class="nav-item"><a class="btn btn-sm btn-nav" href="<?= e(url('register.php')) ?>">Register</a></li>
                <?php endif ?>
            </ul>
        </div>
    </div>
</nav>
<main id="main" class="container page">
    <?php foreach (take_flashes() as [$type, $message]): ?>
        <div class="alert alert-<?= e($type) ?> alert-dismissible" role="alert">
            <?= e($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close message"></button>
        </div>
    <?php endforeach ?>
