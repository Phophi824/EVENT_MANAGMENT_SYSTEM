
<?php
session_start();
require_once __DIR__ . '/includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$currentUserId = (int) $_SESSION['user_id'];
$error = '';
$success = '';

// Send a message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $receiverId = filter_input(INPUT_POST, 'receiver_id', FILTER_VALIDATE_INT);
    $message = trim($_POST['message'] ?? '');

    if (!$receiverId || $receiverId === $currentUserId) {
        $error = 'Please select another registered user.';
    } elseif ($message === '' || mb_strlen($message) > 5000) {
        $error = 'Message must contain 1 to 5000 characters.';
    } else {
        $check = $pdo->prepare('SELECT id FROM users WHERE id = ?');
        $check->execute([$receiverId]);

        if (!$check->fetch()) {
            $error = 'The selected user does not exist.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO messages (sender_id, receiver_id, message)
                 VALUES (?, ?, ?)'
            );
            $stmt->execute([$currentUserId, $receiverId, $message]);

            header('Location: messages.php?with=' . $receiverId . '&sent=1');
            exit;
        }
    }
}

// Load registered users for the recipient list
$stmt = $pdo->prepare(
    'SELECT id, full_name
     FROM users
     WHERE id <> ?
     ORDER BY full_name'
);
$stmt->execute([$currentUserId]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$withId = filter_input(INPUT_GET, 'with', FILTER_VALIDATE_INT);
$partner = null;
$conversation = [];

if ($withId && $withId !== $currentUserId) {
    $stmt = $pdo->prepare('SELECT id, full_name FROM users WHERE id = ?');
    $stmt->execute([$withId]);
    $partner = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($partner) {
        // Only show messages exchanged between the logged-in user
        // and the selected conversation partner.
        $stmt = $pdo->prepare(
            'SELECT m.id, m.sender_id, m.receiver_id,
                    m.message, m.is_read, m.created_at,
                    u.full_name AS sender_name
             FROM messages m
             JOIN users u ON u.id = m.sender_id
             WHERE (m.sender_id = ? AND m.receiver_id = ?)
                OR (m.sender_id = ? AND m.receiver_id = ?)
             ORDER BY m.created_at ASC, m.id ASC'
        );
        $stmt->execute([
            $currentUserId, $withId,
            $withId, $currentUserId
        ]);
        $conversation = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Mark incoming messages from this partner as read.
        $stmt = $pdo->prepare(
            'UPDATE messages
             SET is_read = 1
             WHERE sender_id = ? AND receiver_id = ?'
        );
        $stmt->execute([$withId, $currentUserId]);
    }
}

if (isset($_GET['sent'])) {
    $success = 'Message sent successfully.';
}

function h($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Private Messages</title>
    <link rel="stylesheet" href="CSS/style.css">
</head>
<body>
    <h1>Private Messages</h1>
<?php include 'includes/navbar.php'; ?>
    <p><a href="dashboard.php">Back to Dashboard</a></p>

    <?php if ($error !== ''): ?>
        <p role="alert"><?= h($error) ?></p>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <p><?= h($success) ?></p>
    <?php endif; ?>

    <h2>Start or open a conversation</h2>
    <?php if (!$users): ?>
        <p>There are no other registered users yet. Create a second test account first.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($users as $user): ?>
                <li>
                    <a href="messages.php?with=<?= (int) $user['id'] ?>">
                        <?= h($user['full_name']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($partner): ?>
        <hr>
        <h2>Conversation with <?= h($partner['full_name']) ?></h2>

        <?php if (!$conversation): ?>
            <p>No messages yet. Send the first message below.</p>
        <?php else: ?>
            <?php foreach ($conversation as $item): ?>
                <article>
                    <strong>
                        <?= (int) $item['sender_id'] === $currentUserId
                            ? 'You'
                            : h($item['sender_name']) ?>
                    </strong>
                    <small><?= h($item['created_at']) ?></small>
                    <p><?= nl2br(h($item['message'])) ?></p>
                    <hr>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>

        <form method="post" action="messages.php?with=<?= (int) $partner['id'] ?>">
            <input type="hidden" name="receiver_id"
                   value="<?= (int) $partner['id'] ?>">

            <label for="message">Your message</label>
            <textarea id="message" name="message"
                      maxlength="5000" required></textarea>

            <button type="submit">Send Message</button>
        </form>
    <?php endif; ?>
</body>
</html>
