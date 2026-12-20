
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
$errors = [];
$success = '';

$stmt = $pdo->prepare(
    'SELECT id, full_name, email, profile_picture
     FROM users
     WHERE id = ?'
);
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$fullName = $user['full_name'];
$email = $user['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $errors[] = 'Invalid form submission. Please try again.';
    }

    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($fullName === '' || strlen($fullName) > 100) {
        $errors[] = 'Enter a name of up to 100 characters.';
    }

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 255
    ) {
        $errors[] = 'Enter a valid email address.';
    }

    // Check whether another account uses this email.
    if (!$errors) {
        $stmt = $pdo->prepare(
            'SELECT id FROM users WHERE email = ? AND id <> ?'
        );
        $stmt->execute([$email, $userId]);

        if ($stmt->fetch()) {
            $errors[] = 'That email address is already registered.';
        }
    }

    $newPicture = null;

    // Validate a new profile picture, if one was selected.
    if (
        isset($_FILES['profile_picture']) &&
        $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        $file = $_FILES['profile_picture'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The image upload failed.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'The image must be 2 MB or smaller.';
        } else {
            $imageInfo = @getimagesize($file['tmp_name']);
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            if (
                !$imageInfo ||
                !isset($allowedTypes[$mime]) ||
                !is_uploaded_file($file['tmp_name'])
            ) {
                $errors[] = 'Choose a valid JPG, PNG or WebP image.';
            } else {
                $uploadDirectory = __DIR__ . '/uploads/';

                if (!is_dir($uploadDirectory)) {
                    $errors[] = 'The uploads folder does not exist.';
                } elseif (!is_writable($uploadDirectory)) {
                    $errors[] = 'The uploads folder is not writable.';
                } else {
                    $newPicture = bin2hex(random_bytes(16))
                        . '.' . $allowedTypes[$mime];

                    if (!move_uploaded_file(
                        $file['tmp_name'],
                        $uploadDirectory . $newPicture
                    )) {
                        $errors[] = 'Could not save the profile picture.';
                        $newPicture = null;
                    }
                }
            }
        }
    }

    if (!$errors) {
        if ($newPicture !== null) {
            $stmt = $pdo->prepare(
                'UPDATE users
                 SET full_name = ?, email = ?, profile_picture = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $fullName,
                $email,
                $newPicture,
                $userId
            ]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE users
                 SET full_name = ?, email = ?
                 WHERE id = ?'
            );
            $stmt->execute([$fullName, $email, $userId]);
        }

        $stmt = $pdo->prepare(
            'SELECT id, full_name, email, profile_picture
             FROM users WHERE id = ?'
        );
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        $fullName = $user['full_name'];
        $email = $user['email'];
        $success = 'Your profile has been updated.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Profile</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<main class="form-container">
    <h1>My Profile</h1>
    <?php include 'includes/navbar.php'; ?>

    <?php if ($success !== ''): ?>
        <p class="success">
            <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
        <p class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endforeach; ?>

    <?php if (!empty($user['profile_picture'])): ?>
        <img
            src="uploads/<?= rawurlencode(basename($user['profile_picture'])) ?>"
            alt="Your profile picture"
            width="120"
            height="120"
            style="object-fit: cover; border-radius: 50%;"
        >
    <?php endif; ?>

    <form method="POST" action="profile.php"
          enctype="multipart/form-data">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars(
                   $_SESSION['csrf_token'],
                   ENT_QUOTES,
                   'UTF-8'
               ) ?>">

        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name"
               maxlength="100" required
               value="<?= htmlspecialchars(
                   $fullName,
                   ENT_QUOTES,
                   'UTF-8'
               ) ?>">

        <label for="email">Email Address</label>
        <input type="email" id="email" name="email"
               maxlength="255" required
               value="<?= htmlspecialchars(
                   $email,
                   ENT_QUOTES,
                   'UTF-8'
               ) ?>">

        <label for="profile_picture">Change Profile Picture</label>
        <input type="file" id="profile_picture"
               name="profile_picture"
               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

        <p>Accepted formats: JPG, PNG and WebP. Maximum size: 2 MB.</p>

        <button type="submit">Save Profile</button>
    </form>

    <p><a href="dashboard.php">Return to Dashboard</a></p>
</main>
</body>
</html>
