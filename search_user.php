
<?php
session_start();
require_once __DIR__ . '/includes/db.php';


if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$q = trim($_GET['q'] ?? '');
$users = [];

if ($q !== '') {
    $stmt = $pdo->prepare(
        'SELECT id, full_name, profile_picture
         FROM users
         WHERE full_name LIKE ?
         ORDER BY full_name ASC
         LIMIT 50'
    );
    $stmt->execute(['%' . $q . '%']);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Search Users</title>
    <link rel="stylesheet" href="CSS/style.css">
</head>
<body>
    <h1>Search Users</h1>
<?php include 'includes/navbar.php'; ?>
    <form method="get" action="search_user.php">
        <label for="q">Search by name</label>
        <input type="search" id="q" name="q"
               value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>"
               placeholder="Enter a user's name" required>
        <button type="submit">Search</button>
    </form>

    <?php if ($q !== ''): ?>
        <h2>Search results</h2>

        <?php if (empty($users)): ?>
            <p>No users found.</p>
        <?php else: ?>
            <?php foreach ($users as $user): ?>
                <article>
                    <?php if (!empty($user['profile_picture'])): ?>
                        <img
                            src="<?= htmlspecialchars($user['profile_picture'], ENT_QUOTES, 'UTF-8') ?>"
                            alt="Profile picture"
                            width="80"
                            height="80">
                    <?php endif; ?>

                    <h3><?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?></h3>

                    <a href="view_profile.php?id=<?= (int) $user['id'] ?>">
                        View Profile
                    </a>
                </article>
                <hr>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>

    <p><a href="dashboard.php">Back to Dashboard</a></p>
</body>
</html>
