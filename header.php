<?php
/**
 * ============================================================
 * Fashion DSMS — Shared Header
 * ============================================================
 * Include this at the top of every authenticated page.
 * Sets up HTML head, sidebar, topbar, and opens main content.
 * ============================================================
 */
require_once __DIR__ . '/config.php';
require_login();

$current_user = current_user($pdo);
$current_page = basename($_SERVER['PHP_SELF'], '.php');

/* ── Determine page title ────────────────────────────────── */
$page_titles = [
    'dashboard'      => 'Dashboard',
    'sample_list'    => 'Samples',
    'sample_create'  => 'New Sample',
    'sample_view'    => 'Sample Details',
    'tryon_page'     => 'Virtual Try-On',
    'review_list'    => 'Reviews',
    'review_action'  => 'Review Sample',
    'project_list'   => 'Projects',
    'project_create' => 'New Project',
    'settings'       => 'Settings',
];
$page_title = $page_titles[$current_page] ?? 'Fashion DSMS';

/* ── User initials for avatar ────────────────────────────── */
$initials = '';
$name_parts = explode(' ', $current_user['full_name'] ?? 'U');
foreach ($name_parts as $part) {
    $initials .= strtoupper(substr($part, 0, 1));
}
$initials = substr($initials, 0, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <title><?= sanitize($page_title) ?> — <?= APP_NAME ?></title>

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

<!-- ── Sidebar Overlay (mobile) ──────────────────────────── -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="app-wrapper">

    <!-- ══════════════════════════════════════════════════════
         SIDEBAR
         ══════════════════════════════════════════════════════ -->
    <aside class="sidebar" id="sidebar">

        <!-- Brand -->
        <div class="sidebar-brand">
            <img src="https://d3ss46vukfdtpo.cloudfront.net/static/media/PERFECT_logo_newcolor.ff00d06d.svg" alt="Perfect Corp">
            <div class="brand-text">Fashion <span>DSMS</span></div>
        </div>

        <!-- Navigation -->
        <nav class="sidebar-nav">
            <div class="nav-label">Main</div>

            <div class="nav-item">
                <a class="nav-link <?= $current_page === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">
                    <i class="fa-solid fa-grid-2"></i> Dashboard
                </a>
            </div>

            <div class="nav-item">
                <a class="nav-link <?= in_array($current_page, ['sample_list','sample_create','sample_view']) ? 'active' : '' ?>" href="sample_list.php">
                    <i class="fa-solid fa-shirt"></i> Samples
                </a>
            </div>

            <div class="nav-item">
                <a class="nav-link <?= $current_page === 'tryon_page' ? 'active' : '' ?>" href="tryon_page.php">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Virtual Try-On
                </a>
            </div>

            <div class="nav-item">
                <a class="nav-link <?= $current_page === 'review_list' ? 'active' : '' ?>" href="review_list.php">
                    <i class="fa-solid fa-clipboard-check"></i> Reviews
                </a>
            </div>

            <div class="nav-label">Manage</div>

            <div class="nav-item">
                <a class="nav-link <?= in_array($current_page, ['project_list','project_create']) ? 'active' : '' ?>" href="project_list.php">
                    <i class="fa-solid fa-folder-open"></i> Projects
                </a>
            </div>

            <div class="nav-item">
                <a class="nav-link <?= $current_page === 'settings' ? 'active' : '' ?>" href="settings.php">
                    <i class="fa-solid fa-gear"></i> Settings
                </a>
            </div>
        </nav>

        <!-- User Info -->
        <div class="sidebar-user">
            <div class="user-avatar"><?= $initials ?></div>
            <div class="user-info">
                <div class="user-name"><?= sanitize($current_user['full_name'] ?? 'User') ?></div>
                <div class="user-role"><?= sanitize($current_user['role'] ?? 'designer') ?></div>
            </div>
            <a href="auth_logout.php" class="text-muted ms-auto" title="Logout">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        </div>
    </aside>

    <!-- ══════════════════════════════════════════════════════
         MAIN CONTENT
         ══════════════════════════════════════════════════════ -->
    <div class="main-content">

        <!-- Top Bar -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div>
                    <h1><?= sanitize($page_title) ?></h1>
                </div>
            </div>
            <div class="topbar-right">
                <a href="sample_create.php" class="btn btn-primary btn-sm d-none d-md-inline-flex align-items-center gap-2">
                    <i class="fa-solid fa-plus"></i> New Sample
                </a>
            </div>
        </header>

        <!-- Flash Messages -->
        <?php $flash = get_flash(); if ($flash): ?>
        <div class="px-3 px-md-4 pt-3">
            <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : sanitize($flash['type']) ?> alert-dismissible fade show" role="alert">
                <?= sanitize($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
        <?php endif; ?>

        <!-- Page Content Starts -->
        <div class="page-content">
