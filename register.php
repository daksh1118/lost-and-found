<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/form.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$name = $email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();

    $name = input($_POST, 'name');
    $email = mb_strtolower(input($_POST, 'email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

    $errors = array_filter([
        'name'  => check_length($name, 'Name', 2, 100),
        'email' => filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 150
            ? null : 'Enter a valid email address.',
        // bcrypt reads only the first 72 bytes, so longer passwords are refused.
        'password' => match (true) {
            mb_strlen($password) < 8 => 'Use at least 8 characters.',
            strlen($password) > 72   => 'Use 72 characters or fewer.',
            default                  => null,
        },
        'confirm_password' => $password === $confirm ? null : 'The two passwords do not match.',
    ]);

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors['email'] = 'This email is already registered. Try logging in instead.';
        }
    }

    if (!$errors) {
        try {
            // The role is never read from the form: everyone registers as a student.
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            flash('success', 'Your account is ready. Please log in.');
            redirect('login.php');
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            // Someone registered the same email a moment ago.
            $errors['email'] = 'This email is already registered. Try logging in instead.';
        }
    }
}

$pageTitle = 'Register';
require __DIR__ . '/includes/header.php';
?>
<div class="narrow">
    <h1>Create your account</h1>
    <p class="lead-text">You need one to report items, claim them and save your bio-data.</p>
    <?= error_summary($errors) ?>
    <form method="post" class="panel" data-validate>
        <?= csrf_field() ?>
        <div class="stack">
            <div><?= field('name', 'Full name', $name, $errors, ['attrs' => ['required' => true, 'minlength' => 2, 'maxlength' => 100, 'autocomplete' => 'name']]) ?></div>
            <div><?= field('email', 'Email', $email, $errors, ['type' => 'email', 'attrs' => ['required' => true, 'maxlength' => 150, 'autocomplete' => 'email']]) ?></div>
            <div><?= field('password', 'Password', '', $errors, ['type' => 'password', 'hint' => 'At least 8 characters.', 'attrs' => ['required' => true, 'minlength' => 8, 'maxlength' => 72, 'autocomplete' => 'new-password']]) ?></div>
            <div><?= field('confirm_password', 'Confirm password', '', $errors, ['type' => 'password', 'attrs' => ['required' => true, 'maxlength' => 72, 'autocomplete' => 'new-password', 'data-match' => 'password']]) ?></div>
        </div>
        <div class="form-actions"><button class="btn btn-primary">Register</button></div>
    </form>
    <p>Already registered? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php';
