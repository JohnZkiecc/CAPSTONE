<?php
require_once __DIR__ . '/config.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($username === '' || $full_name === '' || $password === '' || $confirm_password === '') {
        $errors[] = 'All fields are required.';
    }
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }

    if (!$errors) {
        $pdo = get_pdo();
        try {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $errors[] = 'Username is already taken.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                // Public registrations become 'clerk' by default
                $insert = $pdo->prepare('
                    INSERT INTO users (username, full_name, password_hash, role)
                    VALUES (?,?,?, "clerk")
                ');
                $insert->execute([$username, $full_name, $hash]);

                // Auto-login after registration
                $userId = (int)$pdo->lastInsertId();
                $_SESSION['user_id'] = $userId;
                $_SESSION['user'] = [
                    'id' => $userId,
                    'username' => $username,
                    'full_name' => $full_name,
                    'role' => 'clerk',
                ];

                header('Location: dashboard.php');
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error while creating account.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Madrid District Hospital - Register</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container d-flex justify-content-center align-items-center" style="min-height: 100vh;">
    <div class="card shadow-sm" style="max-width: 460px; width: 100%;">
        <div class="card-body">
            <h3 class="card-title mb-3 text-center">Create Account</h3>
            <p class="text-center text-muted mb-4">Register to access the hospital system.</p>
            <?php if ($errors): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $e): ?>
                            <li><?php echo htmlspecialchars($e); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <form method="post" autocomplete="off">
                <div class="mb-3">
                    <label class="form-label" for="full_name">Full Name</label>
                    <input type="text" name="full_name" id="full_name" class="form-control"
                           value="<?php echo htmlspecialchars($full_name ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" name="username" id="username" class="form-control"
                           value="<?php echo htmlspecialchars($username ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" name="password" id="password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="confirm_password">Confirm Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 mb-2">Register</button>
                <div class="text-center">
                    <a href="index.php" class="small">Already have an account? Login</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

