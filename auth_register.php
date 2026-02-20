<?php
/**
 * ============================================================
 * Fashion DSMS — Registration Page
 * ============================================================
 * Allows new users to create an account.
 * Also creates a default project for the user.
 * ============================================================
 */
require_once __DIR__ . '/config.php';

/* ── If already logged in, go to dashboard ───────────────── */
if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = '';
$old = ['full_name' => '', 'email' => '', 'company' => '', 'role' => 'designer'];

/* ── Handle POST (registration) ──────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['full_name'] = trim($_POST['full_name'] ?? '');
    $old['email']     = trim($_POST['email'] ?? '');
    $old['company']   = trim($_POST['company'] ?? '');
    $old['role']      = $_POST['role'] ?? 'designer';
    $password         = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    /* Validation */
    if (empty($old['full_name']) || empty($old['email']) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $password_confirm) {
        $error = 'Passwords do not match.';
    } else {
        /* Check if email already exists */
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$old['email']]);
        if ($stmt->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            /* Create user */
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role, company) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$old['full_name'], $old['email'], $hash, $old['role'], $old['company']]);
            $user_id = $pdo->lastInsertId();

            /* Create a default project for the user */
            $stmt = $pdo->prepare("INSERT INTO projects (name, description, owner_id) VALUES (?, ?, ?)");
            $stmt->execute(['My First Collection', 'Default project created on sign-up.', $user_id]);
            $project_id = $pdo->lastInsertId();

            /* Add user as project owner */
            $stmt = $pdo->prepare("INSERT INTO project_members (project_id, user_id, role) VALUES (?, ?, 'owner')");
            $stmt->execute([$project_id, $user_id]);

            /* Log activity */
            $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, 'registered', 'user', $user_id, 'New account created']);

            /* Auto-login */
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_role'] = $old['role'];
            set_flash('success', 'Welcome to Fashion DSMS! Your account has been created.');
            redirect('dashboard.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Register — <?= APP_NAME ?></title>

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
            <p>Create your account</p>
        </div>

        <!-- Error Message -->
        <?php if ($error): ?>
        <div class="alert alert-danger py-2 fs-sm"><?= sanitize($error) ?></div>
        <?php endif; ?>

        <!-- Register Form -->
        <form method="POST" action="auth_register.php" novalidate>
            <div class="mb-3">
                <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="full_name" name="full_name"
                       placeholder="Jane Doe" value="<?= sanitize($old['full_name']) ?>" required autofocus>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                <input type="email" class="form-control" id="email" name="email"
                       placeholder="you@company.com" value="<?= sanitize($old['email']) ?>" required>
            </div>

            <div class="mb-3">
                <label for="company" class="form-label">Company</label>
                <input type="text" class="form-control" id="company" name="company"
                       placeholder="Acme Fashion Inc." value="<?= sanitize($old['company']) ?>">
            </div>

            <div class="mb-3">
                <label for="role" class="form-label">Role</label>
                <select class="form-select" id="role" name="role">
                    <option value="designer" <?= $old['role'] === 'designer' ? 'selected' : '' ?>>Designer</option>
                    <option value="reviewer" <?= $old['role'] === 'reviewer' ? 'selected' : '' ?>>Reviewer / Buyer</option>
                    <option value="admin" <?= $old['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                <input type="password" class="form-control" id="password" name="password"
                       placeholder="Min. 6 characters" required>
            </div>

            <div class="mb-4">
                <label for="password_confirm" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                <input type="password" class="form-control" id="password_confirm" name="password_confirm"
                       placeholder="Re-enter password" required>
            </div>

            <button type="submit" class="btn btn-primary w-100 btn-lg mb-3">
                <i class="fa-solid fa-user-plus me-2"></i> Create Account
            </button>

            <p class="text-center fs-sm text-muted mb-0">
                Already have an account? <a href="auth_login.php">Sign in</a>
            </p>
        </form>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
