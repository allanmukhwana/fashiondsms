<?php
/**
 * ============================================================
 * Fashion DSMS — Login Page
 * ============================================================
 * Handles user authentication with email and password.
 * Redirects to dashboard on success.
 * ============================================================
 */
require_once __DIR__ . '/config.php';

/* ── If already logged in, go to dashboard ───────────────── */
if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = '';

/* ── Handle POST (login attempt) ─────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        /* Look up user by email */
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            /* Success — set session */
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect('dashboard.php');
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Login — <?= APP_NAME ?></title>

    <!-- Google Font: Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

    <!-- App CSS -->
    <link href="app.css" rel="stylesheet">
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-card">

        <!-- Logo & Title -->
        <div class="auth-logo">
            <img src="https://d3ss46vukfdtpo.cloudfront.net/static/media/PERFECT_logo_newcolor.ff00d06d.svg" alt="Perfect Corp">
            <h2>Fashion <span>DSMS</span></h2>
            <p>Sign in to your account</p>
        </div>

        <!-- Error Message -->
        <?php if ($error): ?>
        <div class="alert alert-danger py-2 fs-sm"><?= sanitize($error) ?></div>
        <?php endif; ?>

        <!-- Flash Message -->
        <?php $flash = get_flash(); if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : sanitize($flash['type']) ?> py-2 fs-sm">
            <?= sanitize($flash['message']) ?>
        </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form method="POST" action="auth_login.php" novalidate>
            <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-envelope text-muted"></i></span>
                    <input type="email" class="form-control" id="email" name="email"
                           placeholder="you@company.com"
                           value="<?= sanitize($_POST['email'] ?? '') ?>" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-lock text-muted"></i></span>
                    <input type="password" class="form-control" id="password" name="password"
                           placeholder="Enter your password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 btn-lg mb-3">
                <i class="fa-solid fa-right-to-bracket me-2"></i> Sign In
            </button>

            <p class="text-center fs-sm text-muted mb-0">
                Don't have an account? <a href="auth_register.php">Create one</a>
            </p>
        </form>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
