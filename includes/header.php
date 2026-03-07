<?php
/**
 * Header Template
 * Includes navigation and sidebar for authenticated pages.
 */
if (!defined('BASE_PATH')) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

$currentUser = getCurrentUser();
$menuItems = $currentUser ? getMenuItems((int) $currentUser['role_id']) : [];
$notifCount = $currentUser ? getUnreadNotificationCount(getDBConnection(), $currentUser['id']) : 0;
$pageTitle = isset($pageTitle) ? $pageTitle . ' — ' . APP_NAME : APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title><?= sanitize($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
    <?php if (isset($extraCss)): ?>
        <?php foreach ((array)$extraCss as $css): ?>
            <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/<?= $css ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
<?php if ($currentUser): ?>
<!-- Top Navbar -->
<nav class="navbar">
    <div class="navbar-brand">
        <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle Sidebar">
            <span></span><span></span><span></span>
        </button>
        <a href="<?= BASE_URL ?>/modules/dashboard/index.php" class="brand-link">
            <span class="brand-icon">🩸</span>
            <span class="brand-text"><?= APP_NAME ?></span>
        </a>
    </div>
    <div class="navbar-right">
        <div class="nav-item notification-bell" id="notifBell">
            <span class="bell-icon">🔔</span>
            <?php if ($notifCount > 0): ?>
                <span class="badge"><?= $notifCount ?></span>
            <?php endif; ?>
            <div class="notification-dropdown" id="notifDropdown">
                <div class="notif-header">Notifications</div>
                <div class="notif-list" id="notifList">
                    <p class="notif-loading">Loading...</p>
                </div>
            </div>
        </div>
        <div class="nav-item user-menu">
            <span class="user-avatar"><?= strtoupper(substr($currentUser['name'], 0, 1)) ?></span>
            <span class="user-name"><?= sanitize($currentUser['name']) ?></span>
            <div class="user-dropdown">
                <div class="dropdown-info">
                    <strong><?= sanitize($currentUser['name']) ?></strong>
                    <small><?= getRoleDisplayName($currentUser['role_name']) ?></small>
                </div>
                <hr>
                <a href="<?= BASE_URL ?>/modules/auth/logout.php" class="dropdown-item text-danger">
                    Logout
                </a>
            </div>
        </div>
    </div>
</nav>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <ul class="sidebar-menu">
        <?php foreach ($menuItems as $item): ?>
            <li class="menu-item <?= isActive($item['url']) ?>">
                <a href="<?= $item['url'] ?>">
                    <span class="menu-icon icon-<?= $item['icon'] ?>"></span>
                    <span class="menu-label"><?= $item['label'] ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
    <div class="sidebar-footer">
        <small>&copy; <?= date('Y') ?> <?= APP_NAME ?></small>
    </div>
</aside>

<!-- Main Content Wrapper -->
<main class="main-content" id="mainContent">
    <div class="container">
        <?= renderFlashMessages() ?>
<?php else: ?>
<!-- Public page (login/register) -->
<div class="auth-wrapper">
    <?= renderFlashMessages() ?>
<?php endif; ?>

