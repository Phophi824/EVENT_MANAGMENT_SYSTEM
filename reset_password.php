
<?php
session_start();
require_once __DIR__ . '/includes/db.php';

$message = '';
$token = $_GET['token'] ?? $_POST['token'] ?? '';

if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    $token = '';
}

$reset = null;

if ($token !== '') {
    $stmt = $pdo->prepare(
        'SELECT id, user_id
         FROM password_resets
         WHERE token_hash = ?
           AND expires_at > NOW()
         LIMIT 1'
    );
    $stmt->execute([hash('sha256', $token)]);
    $reset = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!$reset) {
        $message = 'This reset link is invalid or has expired.';
    } elseif (strlen($password) < 8) {
        $message = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm) {
        $message = 'The passwords do not match.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $update = $pdo->prepare(
            'UPDATE users SET password = ? WHERE id = ?'
        );
        $update->execute([$hash, $reset['user_id']]);

        // Delete the used token so it cannot be reused.
        $delete = $pdo->prepare(
            'DELETE FROM password_resets WHERE id = ?'
        );
        $delete->execute([$reset['id']]);

        $message = 'Password updated successfully. You can now log in.';
        $reset = null;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password</title>
    <link rel="stylesheet" href="CSS/style.css">
</head>
<body>
    <h1>Reset Password</h1>
<?php include 'includes/navbar_guest.php'; ?>
    <?php if ($message !== ''): ?>
        <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($reset): ?>
        <form method="post" action="reset_password.php">
            <input type="hidden" name="token"
                   value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

            <label for="password">New password</label>
            <input type="password" id="password" name="password"
                   minlength="8" autocomplete="new-password" required>

            <label for="confirm_password">Confirm password</label>
            <input type="password" id="confirm_password"
                   name="confirm_password"
                   minlength="8" autocomplete="new-password" required>

            <button type="submit">Update Password</button>
        </form>
    <?php endif; ?>

    <p><a href="login.php">Back to Login</a></p>
</body>
</html>
