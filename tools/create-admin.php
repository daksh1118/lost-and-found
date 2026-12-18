<?php
// Create an administrator, or promote an existing account.
//
//   php tools/create-admin.php admin@college.edu "Admin Name"
//
// Runs only from the command line, so nobody can become an admin through the website.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../includes/bootstrap.php';

[$email, $name] = [mb_strtolower(trim($argv[1] ?? '')), trim($argv[2] ?? 'Administrator')];
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Usage: php tools/create-admin.php admin@college.edu \"Admin Name\"\n");
}

$stmt = $pdo->prepare('SELECT id, role FROM users WHERE email = ?');
$stmt->execute([$email]);
if ($user = $stmt->fetch()) {
    $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$user['id']]);
    exit("$email already had an account and is now an administrator. The password has not changed.\n");
}

echo 'Choose a password (8 to 72 characters, shown as you type): ';
$password = rtrim((string) fgets(STDIN), "\r\n");
if (mb_strlen($password) < 8 || strlen($password) > 72) {
    exit("The password must be 8 to 72 characters. Nothing was created.\n");
}

$pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'admin')")
    ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
echo "Administrator $email created.\n";
