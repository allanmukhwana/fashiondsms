<?php
/**
 * ============================================================
 * Fashion DSMS — Settings Page
 * ============================================================
 * Allows users to update their profile information and
 * view API configuration status.
 * ============================================================
 */
require_once __DIR__ . '/header.php';

$uid   = current_user_id();
$error = '';
$user  = $current_user;

/* ── Handle Profile Update POST ──────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $company   = trim($_POST['company'] ?? '');
    $email     = trim($_POST['email'] ?? '');

    if (empty($full_name) || empty($email)) {
        $error = 'Name and email are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        /* Check email uniqueness (exclude current user) */
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $uid]);
        if ($stmt->fetch()) {
            $error = 'This email is already in use by another account.';
        } else {
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, company = ? WHERE id = ?");
            $stmt->execute([$full_name, $email, $company, $uid]);

            set_flash('success', 'Profile updated successfully.');
            redirect('settings.php');
        }
    }
}

/* ── Handle Password Change POST ─────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_pw = $_POST['current_password'] ?? '';
    $new_pw     = $_POST['new_password'] ?? '';
    $confirm_pw = $_POST['confirm_password'] ?? '';

    if (empty($current_pw) || empty($new_pw)) {
        $error = 'Please fill in all password fields.';
    } elseif (!password_verify($current_pw, $user['password'])) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($new_pw) < 6) {
        $error = 'New password must be at least 6 characters.';
    } elseif ($new_pw !== $confirm_pw) {
        $error = 'New passwords do not match.';
    } else {
        $hash = password_hash($new_pw, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hash, $uid]);

        set_flash('success', 'Password changed successfully.');
        redirect('settings.php');
    }
}

/* ── Refresh user data after potential update ────────────── */
$user = current_user($pdo);
?>

<!-- ══════════════════════════════════════════════════════════
     SETTINGS
     ══════════════════════════════════════════════════════════ -->
<div class="row g-4">

    <!-- Profile Settings -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <i class="fa-solid fa-user-pen me-2 text-primary"></i>Profile Settings
            </div>
            <div class="card-body">

                <?php if ($error && isset($_POST['update_profile'])): ?>
                <div class="alert alert-danger py-2 fs-sm"><?= sanitize($error) ?></div>
                <?php endif; ?>

                <form method="POST" novalidate>
                    <input type="hidden" name="update_profile" value="1">

                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="full_name" name="full_name"
                               value="<?= sanitize($user['full_name']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?= sanitize($user['email']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="company" class="form-label">Company</label>
                        <input type="text" class="form-control" id="company" name="company"
                               value="<?= sanitize($user['company'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <input type="text" class="form-control" value="<?= ucfirst($user['role']) ?>" disabled>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Password + API Status -->
    <div class="col-lg-6">

        <!-- Change Password -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fa-solid fa-lock me-2 text-primary"></i>Change Password
            </div>
            <div class="card-body">

                <?php if ($error && isset($_POST['change_password'])): ?>
                <div class="alert alert-danger py-2 fs-sm"><?= sanitize($error) ?></div>
                <?php endif; ?>

                <form method="POST" novalidate>
                    <input type="hidden" name="change_password" value="1">

                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password</label>
                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                    </div>

                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password</label>
                        <input type="password" class="form-control" id="new_password" name="new_password"
                               placeholder="Min. 6 characters" required>
                    </div>

                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>

                    <button type="submit" class="btn btn-outline-primary">
                        <i class="fa-solid fa-key me-1"></i> Update Password
                    </button>
                </form>
            </div>
        </div>

        <!-- API Configuration Status -->
        <div class="card">
            <div class="card-header">
                <i class="fa-solid fa-plug me-2 text-primary"></i>API Configuration
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <?php if (!empty(PERFECTCORP_API_KEY)): ?>
                    <div class="stat-icon success" style="width:40px;height:40px;font-size:1rem;">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div>
                        <div class="fw-600 fs-sm">Perfect Corp API</div>
                        <div class="fs-xs text-success">Connected</div>
                    </div>
                    <?php else: ?>
                    <div class="stat-icon danger" style="width:40px;height:40px;font-size:1rem;">
                        <i class="fa-solid fa-circle-xmark"></i>
                    </div>
                    <div>
                        <div class="fw-600 fs-sm">Perfect Corp API</div>
                        <div class="fs-xs text-danger">Not configured</div>
                    </div>
                    <?php endif; ?>
                </div>

                <p class="fs-xs text-muted mb-2">
                    The Perfect Corp YouCam API powers AI rendering and virtual try-on features.
                    Set your API key in <code>config.php</code>.
                </p>
                <a href="https://yce.makeupar.com/api-console/en/api-keys/" target="_blank" class="fs-xs fw-600">
                    Get API Key <i class="fa-solid fa-external-link ms-1"></i>
                </a>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
