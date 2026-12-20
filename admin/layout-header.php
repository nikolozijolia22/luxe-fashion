<?php
/**
 * LUXE FASHION - Admin Layout Header
 * $adminTitle and $adminCurrent must be set before including this.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminTitle ?? 'Admin') ?> | LUXE Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/admin/admin.css">
    <?php if (isset($adminExtraCSS)) echo $adminExtraCSS; ?>
</head>
<body class="admin-body">
<div class="admin-wrapper">
    <!-- Sidebar -->
    <aside class="admin-sidebar" id="admin-sidebar">
        <div class="admin-logo">
            <span>LUXE</span><span class="admin-logo-sub">ADMIN</span>
        </div>
        <nav class="admin-nav">
            <?= adminNav($adminCurrent ?? '') ?>
        </nav>
        <div class="admin-sidebar-footer">
            <a href="<?= SITE_URL ?>/" target="_blank" class="admin-nav-link">
                <i class="fas fa-external-link-alt"></i><span>View Site</span>
            </a>
            <a href="<?= SITE_URL ?>/admin/logout.php" class="admin-nav-link admin-logout">
                <i class="fas fa-sign-out-alt"></i><span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main -->
    <div class="admin-main">
        <!-- Top bar -->
        <header class="admin-topbar">
            <button class="admin-sidebar-toggle" id="sidebar-toggle">
                <i class="fas fa-bars"></i>
            </button>
            <div class="admin-topbar-right">
                <span class="admin-greeting">Hi, <?= e($_SESSION['admin_name'] ?? 'Admin') ?></span>
                <a href="<?= SITE_URL ?>/admin/logout.php" class="btn btn-sm btn-outline-admin">Logout</a>
            </div>
        </header>

        <!-- Flash messages -->
        <?php
        $flash = getFlash();
        if ($flash): ?>
        <div class="admin-alert admin-alert-<?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
            <button onclick="this.parentElement.remove()">×</button>
        </div>
        <?php endif; ?>

        <!-- Page content starts -->
        <div class="admin-content">
