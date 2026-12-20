
<?php
session_start();
require_once __DIR__ . '/includes/db.php';

$errors = [];
$full_name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($full_name === '' || strlen($full_name) > 100) {
        $errors[] = 'Enter a name of up to 100 characters.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 255) {
        $errors[] = 'Enter a valid email address.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    $pictureName = null;

    if (isset($_FILES['profile_picture']) &&
        $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE) {

        $file = $_FILES['profile_picture'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The image upload failed.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'The image must be 2 MB or smaller.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowed[$mime])) {
                $errors[] = 'Upload a JPG, PNG or WebP image.';
            } else {
                $pictureName = bin2hex(random_bytes(16))
                    . '.' . $allowed[$mime];
            }
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'SELECT id FROM users WHERE email = ?'
        );
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $errors[] = 'That email address is already registered.';
        }
    }

    if (!$errors) {
        $uploadDir = __DIR__ . '/uploads';

        if (!is_dir($uploadDir) &&
            !mkdir($uploadDir, 0755, true)) {
            $errors[] = 'Could not create the uploads folder.';
        }
    }

    if (!$errors) {
        $savedPicture = false;

        try {
            if ($pictureName !== null) {
                if (!move_uploaded_file(
                    $_FILES['profile_picture']['tmp_name'],
                    $uploadDir . '/' . $pictureName
                )) {
                    throw new RuntimeException(
                        'Could not save the profile picture.'
                    );
                }
                $savedPicture = true;
            }

            $stmt = $pdo->prepare(
                'INSERT INTO users
                 (full_name, email, password, profile_picture)
                 VALUES (?, ?, ?, ?)'
            );

            $stmt->execute([
                $full_name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $pictureName
            ]);

            $_SESSION['user_id'] = (int) $pdo->lastInsertId();
            session_regenerate_id(true);

            header('Location: dashboard.php');
            exit;
        } catch (Throwable $e) {
            if ($savedPicture && $pictureName !== null) {
                @unlink($uploadDir . '/' . $pictureName);
            }

            if ($e instanceof PDOException &&
                $e->getCode() === '23000') {
                $errors[] =
                    'That email address is already registered.';
            } else {
                error_log($e->getMessage());
                $errors[] =
                    'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="js/script.js" defer></script>
</head>
<body>
<main class="form-container">
    <h1>Create Your Account</h1>
<?php include 'includes/navbar_guest.php'; ?>
    <?php foreach ($errors as $error): ?>
        <p class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endforeach; ?>

    <form method="POST" enctype="multipart/form-data"
          id="registerForm">
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name"
               maxlength="100" required
               value="<?= htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') ?>">

        <label for="email">Email Address</label>
        <input type="email" id="email" name="email"
               maxlength="255" required
               value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">

        <label for="password">Password</label>
        <input type="password" id="password" name="password"
               minlength="8" required>

        <label for="profile_picture">Profile Picture (optional)</label>
        <input type="file" id="profile_picture"
               name="profile_picture"
               accept="image/jpeg,image/png,image/webp">

        <img id="imagePreview" alt="Image preview"
             hidden style="max-width:150px;">

        <button type="submit">Register</button>
    </form>

    <p>Already registered? <a href="login.php">Log in</a></p>
</main>
</body>
</html>
