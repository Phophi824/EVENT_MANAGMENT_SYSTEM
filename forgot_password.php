
<?php
session_start();
require_once __DIR__ . '/includes/db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'If that email is registered, password reset instructions are available.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Invalidate earlier reset tokens for this user.
            $delete = $pdo->prepare(
                'DELETE FROM password_resets WHERE user_id = ?'
            );
            $delete->execute([$user['id']]);

            // Generate a random token; store only its SHA-256 hash.
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);

            $insert = $pdo->prepare(
                'INSERT INTO password_resets
                 (user_id, token_hash, expires_at)
                 VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))'
            );
            $insert->execute([$user['id'], $tokenHash]);

            // Local development only: show a reset link.
            // For production, send it through a secure email service.
            $resetLink = 'http://' . $_SERVER['HTTP_HOST']
                . dirname($_SERVER['SCRIPT_NAME'])
                . '/reset_password.php?token=' . urlencode($token);

            $message = 'For local testing, use this reset link: '
                . $resetLink;
        } else {
            $message = 'If that email is registered, password reset instructions are available.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="CSS/style.css">
</head>
<body>
    <h1>Forgot Password</h1>
    <p>Enter your registered email address.</p>
<?php include 'includes/navbar_guest.php'; ?>
    <?php if ($message !== ''): ?>
        <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" action="forgot_password.php">
        <label for="email">Email address</label>
        <input type="email" id="email" name="email" required>
        <button type="submit">Generate Reset Link</button>
    </form>

    <p><a href="login.php">Back to Login</a></p>
</body>
</html>
