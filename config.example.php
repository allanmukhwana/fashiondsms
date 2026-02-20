<?php
/**
 * ============================================================
 * Fashion DSMS — Configuration File
 * ============================================================
 * Central configuration for database, API keys, and app settings.
 * Update the values below to match your environment.
 * ============================================================
 */

/* ── Session ─────────────────────────────────────────────── */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ── Error Reporting (disable in production) ─────────────── */
error_reporting(E_ALL);
ini_set('display_errors', 1);

/* ── Database Credentials ────────────────────────────────── */
define('DB_HOST', 'localhost');
define('DB_NAME', 'fashiondsms');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/* ── Perfect Corp YouCam API ─────────────────────────────── */
// Get your API key from: https://yce.makeupar.com/api-console/en/api-keys/
define('PERFECTCORP_API_KEY', ''); // <-- Paste your Bearer token here
define('PERFECTCORP_API_BASE', 'https://yce-api-01.makeupar.com');

/* ── App Settings ────────────────────────────────────────── */
define('APP_NAME', 'Fashion DSMS');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost:8000'); // Change in production
define('UPLOAD_DIR', __DIR__ . '/uploads/');

/* ── Colour Palette ──────────────────────────────────────── */
define('COLOR_PRIMARY', '#F23B77');
define('COLOR_SECONDARY', '#212529');
define('COLOR_BG', '#FFFFFF');

/* ── Database Connection (PDO) ───────────────────────────── */
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

/* ── Ensure uploads directory exists ─────────────────────── */
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

/* ── Helper: Redirect ────────────────────────────────────── */
function redirect($url) {
    header("Location: $url");
    exit;
}

/* ── Helper: Flash Messages ──────────────────────────────── */
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/* ── Helper: Sanitize Input ──────────────────────────────── */
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/* ── Helper: Check if user is logged in ──────────────────── */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/* ── Helper: Require login ───────────────────────────────── */
function require_login() {
    if (!is_logged_in()) {
        set_flash('warning', 'Please log in to continue.');
        redirect('auth_login.php');
    }
}

/* ── Helper: Get current user ID ─────────────────────────── */
function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/* ── Helper: Get current user data ───────────────────────── */
function current_user($pdo) {
    if (!is_logged_in()) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([current_user_id()]);
    return $stmt->fetch();
}

/* ── Helper: Format date ─────────────────────────────────── */
function fmt_date($date) {
    return date('M d, Y', strtotime($date));
}

function fmt_datetime($date) {
    return date('M d, Y h:i A', strtotime($date));
}

/* ── Helper: Generate a short unique ID ──────────────────── */
function short_id($length = 8) {
    return substr(bin2hex(random_bytes($length)), 0, $length);
}
