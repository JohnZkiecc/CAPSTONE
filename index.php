<?php
require_once __DIR__ . '/config.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $pdo = get_pdo();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'full_name' => $user['full_name'],
                'role' => $user['role'],
            ];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    } else {
        $error = 'Please enter username and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Madrid District Hospital - Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
/* BACKGROUND */
body.login-bg {
    min-height: 100vh;
    margin: 0;
    font-family: 'Segoe UI', Arial, sans-serif;

    background:
        linear-gradient(rgba(0,0,0,0.45), rgba(0,0,0,0.45)),
        url('Hospitall.png');

    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    background-attachment: fixed;

    display: flex;
    align-items: center;
    justify-content: center;
}

/* LOGIN CARD */
.login-overlay {
    backdrop-filter: blur(6px);
    background-color: rgba(255, 255, 255, 0.92);

    border-radius: 14px;
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.25);

    padding: 25px;
    max-width: 400px;
    width: 100%;

    margin-top: 60px; /* space for logo */
}

/* LOGO */
.logo-container {
    display: flex;
    justify-content: center;
    margin-top: -70px;
    margin-bottom: 10px;
}

.logo-container img {
    width: 90px;
    height: 90px;
    border-radius: 50%;
    background: #fff;
    padding: 6px;
    border: 3px solid #1e7e34;
    box-shadow: 0 8px 20px rgba(0,0,0,0.25);
}

/* TITLE */
.card-title {
    color: #1e7e34;
    font-weight: 700;
    letter-spacing: 1px;
    text-align: center;
}

/* SUBTEXT */
.login-overlay p {
    color: #6c757d;
    text-align: center;
}

/* INPUT FIELDS */
.login-overlay input {
    border-radius: 8px;
    padding: 10px;
    border: 1px solid #ced4da;
    transition: 0.3s;
}

.login-overlay input:focus {
    border-color: #1e7e34;
    box-shadow: 0 0 0 0.2rem rgba(30, 126, 52, 0.2);
}

/* BUTTON */
.login-overlay .btn {
    background-color: #1e7e34;
    border: none;
    border-radius: 8px;
    padding: 10px;
    font-weight: 500;
    transition: 0.3s;
}

.login-overlay .btn:hover {
    background-color: #155d27;
}

/* SMALL TEXT */
.login-overlay .text-muted.small {
    color: #6c757d !important;
}

/* MOBILE */
@media (max-width: 575.98px) {
    body.login-bg {
        background-attachment: scroll;
        background-position: center top;
    }

    .login-overlay {
        margin: 120px 1rem 1.5rem;
    }
}

/* CHATBOT BUTTON */
#chatbot-toggle {
    position: fixed;
    bottom: 20px;
    right: 20px;
    background: #1e7e34;
    color: #fff;
    border: none;
    padding: 12px 15px;
    border-radius: 50%;
    cursor: pointer;
    z-index: 9999;
    box-shadow: 0 4px 10px rgba(0,0,0,0.3);
}
    </style>
</head>

<body class="login-bg">

<div class="container d-flex justify-content-center align-items-center" style="min-height: 100vh;">
    <div class="card shadow-sm login-overlay" style="max-width: 420px; width: 100%;">
        
        <div class="card-body">

            <!-- ✅ LOGO -->
            <div class="logo-container">
                <img src="Hospital.png" alt="Hospital Logo">
            </div>

            <!-- ✅ TITLE -->
            <h3 class="card-title mb-1">MADRID DISTRICT HOSPITAL</h3>
            <p class="mb-4">
                Surigao Del Sur<br>
                <small>Admission, Confinement & Discharge System</small>
            </p>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="post" autocomplete="off">
                <div class="mb-3 text-start">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" name="username" id="username" class="form-control"
                           value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>" required>
                </div>

                <div class="mb-3 text-start">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" name="password" id="password" class="form-control" required>

                    <div class="form-check mt-1">
                        <input class="form-check-input" type="checkbox" id="togglePassword">
                        <label class="form-check-label small" for="togglePassword">
                            Show password
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn w-100 mb-2">Sign in</button>
            </form>

            <div class="d-flex justify-content-between align-items-center mt-2">
                <span class="text-muted small">Default admin: admin / admin123</span>
                <a href="register.php" class="small">Create account</a>
            </div>

        </div>
    </div>
</div>

<button id="chatbot-toggle">💬</button>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
(function () {
    const toggle = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    if (toggle && passwordInput) {
        toggle.addEventListener('change', function () {
            passwordInput.type = this.checked ? 'text' : 'password';
        });
    }
})();
</script>

</body>
</html>