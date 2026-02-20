<?php
/**
 * ============================================================
 * Fashion DSMS — Entry Point
 * ============================================================
 * Redirects to dashboard if logged in, otherwise to login.
 * ============================================================
 */
require_once __DIR__ . '/config.php';

if (is_logged_in()) {
    redirect('dashboard.php');
} else {
    redirect('auth_login.php');
}
