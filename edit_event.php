
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/includes/db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$userId = (int) $_SESSION['user_id'];
$eventId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$eventId || $eventId < 1) {
    http_response_code(400);
    exit('Invalid event ID.');
}

// Only the event owner can open this page.
$stmt = $pdo->prepare(
    'SELECT id, title, description, location, event_date
     FROM events
     WHERE id = ? AND created_by = ?'
);
$stmt->execute([$eventId, $userId]);
$event = $stmt->fetch();

if (!$event) {
    http_response_code(404);
    exit('Event not found or you do not have permission to edit it.');
}

$title = $event['title'];
$description = $event['description'] ?? '';
$location = $event['location'];
$eventDate = date(
    'Y-m-d\TH:i',
    strtotime($event['event_date'])
);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Invalid form submission. Please try again.';
    }

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $eventDate = trim($_POST['event_date'] ?? '');

    if ($title === '' || strlen($title) > 150) {
        $errors[] = 'Enter a title of up to 150 characters.';
    }

    if (strlen($description) > 10000) {
        $errors[] = 'Description must be 10,000 characters or less.';
    }

    if ($location === '' || strlen($location) > 255) {
        $errors[] = 'Enter a location of up to 255 characters.';
    }

    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d\TH:i',
        $eventDate
    );
    $dateErrors = DateTimeImmutable::getLastErrors();

    if (
        !$date ||
        ($dateErrors !== false &&
         ($dateErrors['warning_count'] > 0 ||
          $dateErrors['error_count'] > 0)) ||
        $date->format('Y-m-d\TH:i') !== $eventDate
    ) {
        $errors[] = 'Choose a valid event date and time.';
    } elseif ($date <= new DateTimeImmutable()) {
        $errors[] = 'The event date must be in the future.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'UPDATE events
             SET title = ?, description = ?, location = ?, event_date = ?
             WHERE id = ? AND created_by = ?'
        );

        $stmt->execute([
            $title,
            $description,
            $location,
            $date->format('Y-m-d H:i:s'),
            $eventId,
            $userId
        ]);

        header('Location: dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Event</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<main class="form-container">
    <h1>Edit Event</h1>

    <?php foreach ($errors as $error): ?>
        <p class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endforeach; ?>
    <?php include 'includes/navbar.php'; ?>

    <form method="POST" action="edit_event.php?id=<?= (int) $eventId ?>">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <label for="title">Event Title</label>
        <input id="title" name="title" maxlength="150" required
               value="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>">

        <label for="description">Description</label>
        <textarea id="description" name="description"
                  maxlength="10000" rows="5"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></textarea>

        <label for="location">Location</label>
        <input id="location" name="location" maxlength="255" required
               value="<?= htmlspecialchars($location, ENT_QUOTES, 'UTF-8') ?>">

        <label for="event_date">Event Date and Time</label>
        <input type="datetime-local" id="event_date" name="event_date"
               required value="<?= htmlspecialchars($eventDate, ENT_QUOTES, 'UTF-8') ?>">

        <button type="submit">Save Changes</button>
    </form>

    <p><a href="dashboard.php">Cancel and return to dashboard</a></p>
</main>
</body>
</html>
