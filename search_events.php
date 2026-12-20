
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/includes/db.php';

$search = trim($_GET['q'] ?? '');
$events = [];

if (strlen($search) > 100) {
    $search = substr($search, 0, 100);
}

if ($search !== '') {
    $stmt = $pdo->prepare(
        'SELECT
            events.id,
            events.title,
            events.description,
            events.location,
            events.event_date,
            events.created_by,
            users.full_name AS organiser
         FROM events
         INNER JOIN users ON events.created_by = users.id
         WHERE events.title LIKE ?
            OR events.description LIKE ?
            OR events.location LIKE ?
         ORDER BY events.event_date ASC'
    );

    $term = '%' . $search . '%';
    $stmt->execute([$term, $term, $term]);
    $events = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Search Events</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<main class="form-container">
    <h1>Search Events</h1>
    <?php include 'includes/navbar.php'; ?>

    <form method="GET" action="search_events.php">
        <label for="q">Search by title, description or location</label>
        <input
            type="search"
            id="q"
            name="q"
            maxlength="100"
            value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
            placeholder="Enter an event or location..."
        >
        <button type="submit">Search</button>
    </form>

    <?php if ($search !== ''): ?>
        <h2>Search Results</h2>

        <?php if (count($events) > 0): ?>
            <?php foreach ($events as $event): ?>
                <article>
                    <h3>
                        <?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?>
                    </h3>

                    <p>
                        <strong>Location:</strong>
                        <?= htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <p>
                        <strong>Date:</strong>
                        <?= htmlspecialchars(
                            date('d M Y, H:i', strtotime($event['event_date'])),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>

                    <p>
                        <strong>Organiser:</strong>
                        <?= htmlspecialchars($event['organiser'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <p>
                        <?= nl2br(htmlspecialchars(
                            $event['description'] ?? '',
                            ENT_QUOTES,
                            'UTF-8'
                        )) ?>
                    </p>

                    <?php if ((int) $event['created_by'] === (int) $_SESSION['user_id']): ?>
                        <p>
                            <a href="edit_event.php?id=<?= (int) $event['id'] ?>">
                                Edit Event
                            </a>
                        </p>
                    <?php endif; ?>
                </article>
                <hr>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No events matched your search. Try another keyword.</p>
        <?php endif; ?>
    <?php else: ?>
        <p>Enter a keyword to find events.</p>
    <?php endif; ?>

    <p><a href="dashboard.php">Return to Dashboard</a></p>
</main>
</body>
</html>
