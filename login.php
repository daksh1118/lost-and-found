<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/form.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$email = '';
$failed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();

    $email = mb_strtolower(input($_POST, 'email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    $stmt = $pdo->prepare('SELECT id, name, role, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $returnTo = $_SESSION['return_to'] ?? null;
        unset($_SESSION['return_to']);
        log_in($user);

        if ($returnTo) {
            header('Location: ' . $returnTo, true, 303);
            exit;
        }
        redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'dashboard.php');
    }
    // One message for both cases, so the form does not reveal which emails exist.
    $failed = true;
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<div class="narrow">
    <h1>Log in</h1>
    <?php if ($failed): ?>
        <div class="alert alert-danger" role="alert">That email and password do not match an account.</div>
    <?php endif ?>
    <form method="post" class="panel" data-validate>
        <?= csrf_field() ?>
        <div class="stack">
            <div><?= field('email', 'Email', $email, [], ['type' => 'email', 'attrs' => ['required' => true, 'maxlength' => 150, 'autocomplete' => 'email']]) ?></div>
            <div><?= field('password', 'Password', '', [], ['type' => 'password', 'attrs' => ['required' => true, 'autocomplete' => 'current-password']]) ?></div>
        </div>
        <div class="form-actions"><button class="btn btn-primary">Log in</button></div>
    </form>
    <p>New here? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php';
