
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

$errors = [];
$title = '';
$description = '';
$location = '';
$eventDate = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $eventDate = trim($_POST['event_date'] ?? '');
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Invalid form submission. Please try again.';
    }

    if ($title === '' || strlen($title) > 150) {
        $errors[] = 'Enter an event title of up to 150 characters.';
    }

    if (strlen($description) > 10000) {
        $errors[] = 'Description is too long.';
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
            'INSERT INTO events
             (title, description, location, event_date, created_by)
             VALUES (?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $title,
            $description,
            $location,
            $date->format('Y-m-d H:i:s'),
            $_SESSION['user_id']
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
    <title>Create Event</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<main class="form-container">
    <h1>Create an Event</h1>

    <?php foreach ($errors as $error): ?>
        <p class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endforeach; ?>

    <form method="POST" action="create_event.php">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <label for="title">Event Title</label>
        <input type="text" id="title" name="title"
               maxlength="150" required
               value="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>">

        <label for="description">Description</label>
        <textarea id="description" name="description"
                  rows="5" maxlength="10000"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></textarea>

        <label for="location">Location</label>
        <input type="text" id="location" name="location"
               maxlength="255" required
               value="<?= htmlspecialchars($location, ENT_QUOTES, 'UTF-8') ?>">

        <label for="event_date">Event Date and Time</label>
        <input type="datetime-local" id="event_date"
               name="event_date" required
               value="<?= htmlspecialchars($eventDate, ENT_QUOTES, 'UTF-8') ?>">

        <button type="submit">Create Event</button>
    </form>

    <p><a href="dashboard.php">Back to Dashboard</a></p>
    <?php include 'includes/navbar.php'; ?>
</main>
</body>
</html>
