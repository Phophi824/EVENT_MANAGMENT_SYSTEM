

<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/includes/db.php';

$stmt = $pdo->query(
    'SELECT e.id, e.title, e.description, e.location,
            e.event_date, e.created_by, u.full_name
     FROM events e
     JOIN users u ON e.created_by = u.id
     ORDER BY e.event_date ASC'
);

$events = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Event Management Dashboard</title>
    <link rel="stylesheet" href="/EVENT_MANAGMENT_SYSTEM/css/style.css?v=2">
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<main class="dashboard-container">
    <header class="dashboard-header">
      <header>
    <p>EVENT MANAGEMENT SYSTEM</p>
    <h1>Online Event Management</h1>
    <p>Welcome to your event dashboard!</p>
</header>

<nav class="dashboard-nav">
    <a class="nav-link" href="profile.php">My Profile</a>
    <a class="nav-link" href="search_events.php">Search Events</a>
    <a class="nav-link" href="messages.php">Private Messages</a>
    <a class="nav-link" href="create_event.php">+ Create New Event</a>
    <a class="nav-link" href="logout.php">Log Out</a>
</nav>

    <section class="events-section">
        <div class="section-heading">
            <div>
                <h2>Available Events</h2>
                <p>Explore the events currently listed on the platform.</p>
            </div>
        </div>

        <?php if (!$events): ?>
            <div class="empty-state">
                <h3>No events yet</h3>
                <p>There are no events to display. You can create a new event to get started.</p>
                <a class="nav-link nav-primary" href="create_event.php">
                    + Create New Event
                </a>
            </div>
        <?php else: ?>

            <div class="events-grid">
                <?php foreach ($events as $event): ?>
                    <article class="event-card">

                        <div class="event-card-header">
                            <span class="event-label">EVENT</span>
                            <h3>
                                <?= htmlspecialchars(
                                    $event['title'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </h3>
                        </div>

                        <div class="event-details">
                            <p>
                                <strong>Location</strong>
                                <span>
                                    <?= htmlspecialchars(
                                        $event['location'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </span>
                            </p>

                            <p>
                                <strong>Date and time</strong>
                                <span>
                                    <?= htmlspecialchars(
                                        $event['event_date'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </span>
                            </p>

                            <p>
                                <strong>Organiser</strong>
                                <span>
                                    <?= htmlspecialchars(
                                        $event['full_name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </span>
                            </p>
                        </div>

                        <div class="event-description">
                            <?= nl2br(htmlspecialchars(
                                $event['description'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            )) ?>
                        </div>

                        <?php if (
                            (int) $event['created_by']
                            === (int) $_SESSION['user_id']
                        ): ?>
                            <div class="event-actions">
                                <a
                                    class="nav-link"
                                    href="edit_event.php?id=<?= (int) $event['id'] ?>"
                                >
                                    Edit Event
                                </a>

                                <form
                                    class="delete-event-form"
                                    method="POST"
                                    action="delete_event.php"
                                    onsubmit="return confirm('Are you sure you want to delete this event? This cannot be undone.');"
                                >
                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $event['id'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars(
                                            $_SESSION['csrf_token'] ?? '',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="delete-button"
                                    >
                                        Delete Event
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>

                    </article>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>
    </section>

    <footer class="dashboard-footer">
        Online Event Management System
    </footer>

</main>

</body>
</html>
