

<?php
session_start();
require_once __DIR__ . '/includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$profileId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$profileId || $profileId < 1) {
    http_response_code(400);
    exit('Invalid user ID.');
}

$stmt = $pdo->prepare(
    'SELECT id, full_name, profile_picture, created_at
     FROM users
     WHERE id = ?
     LIMIT 1'
);
$stmt->execute([$profileId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    exit('User profile not found.');
}

function escapeProfile($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User Profile</title>
    <link rel="stylesheet" href="CSS/style.css">
</head>
<body>
    <h1>User Profile</h1>
<?php include 'includes/navbar.php'; ?>
    <?php if (!empty($user['profile_picture'])): ?>
        <img
            src="<?= escapeProfile($user['profile_picture']) ?>"
            alt="Profile picture of <?= escapeProfile($user['full_name']) ?>"
            width="150"
            height="150">
    <?php endif; ?>

    <h2><?= escapeProfile($user['full_name']) ?></h2>

    <p>
        Member since:
        <?= escapeProfile($user['created_at']) ?>
    </p>

    <p>This is a view-only profile. You cannot edit another user's details.</p>

    <p><a href="search_user.php">Back to User Search</a></p>
    <p><a href="dashboard.php">Back to Dashboard</a></p>
</body>
</html>
