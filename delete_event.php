
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

$token = $_POST['csrf_token'] ?? '';

if (!is_string($token) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)) {
    http_response_code(403);
    exit('Invalid security token. Return to the dashboard and try again.');
}

$eventId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$eventId || $eventId < 1) {
    http_response_code(400);
    exit('Invalid event ID.');
}

$stmt = $pdo->prepare(
    'DELETE FROM events WHERE id = ? AND created_by = ?'
);
$stmt->execute([
    $eventId,
    (int) $_SESSION['user_id']
]);

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    exit('Event not found or you do not have permission to delete it.');
}

header('Location: dashboard.php');
exit;
?>
