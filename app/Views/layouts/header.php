<?php

use App\Services\AuthService;
use App\Models\Notification;

$user = AuthService::user();
$unreadCount = $user ? (new Notification())->unreadCount((int)$user['id']) : 0;
$isActive = function (string $path): bool {
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    return str_starts_with($uri, $path);
};
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$isAuthPage = str_ends_with($uri, '/login') || str_ends_with($uri, '/logout');
if ($isAuthPage) {
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
}

$pageMeta = isset($pageMeta) && is_string($pageMeta) ? trim($pageMeta) : '';
$documentTitle = $pageMeta !== ''
    ? $pageMeta . ' | AFAR'
    : 'AFAR — Annual Faculty Appraisal & Review System';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($documentTitle) ?></title>
    <!-- Early theme boot: reads localStorage and tags <html> before the
         stylesheet loads, so there is never a flash of the wrong theme.
         Default is light, which is exactly how the app rendered before the
         toggle existed. Exposes window.afarTheme()/afarSetTheme() and the
         `afar:themechange` document event for pages (charts, etc.). -->
    <script>
    (function () {
        var KEY = 'afar-theme';
        var root = document.documentElement;
        var stored = null;
        try { stored = window.localStorage.getItem(KEY); } catch (e) { stored = null; }
        root.setAttribute('data-theme', stored === 'dark' ? 'dark' : 'light');

        var current = function () {
            return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
        };

        var syncButtons = function () {
            var next = current() === 'dark' ? 'light' : 'dark';
            var label = next === 'dark' ? 'Switch to dark theme' : 'Switch to light theme';
            var icon = next === 'dark' ? 'dark_mode' : 'light_mode';
            Array.prototype.forEach.call(document.querySelectorAll('[data-theme-toggle]'), function (btn) {
                btn.setAttribute('aria-label', label);
                btn.setAttribute('title', label);
                var glyph = btn.querySelector('.ms-icon');
                if (glyph) { glyph.textContent = icon; }
            });
        };

        window.AFAR_THEME_KEY = KEY;
        window.afarTheme = current;
        window.afarSetTheme = function (next) {
            next = next === 'dark' ? 'dark' : 'light';
            root.setAttribute('data-theme', next);
            try { window.localStorage.setItem(KEY, next); } catch (e) {}
            var event;
            try {
                event = new CustomEvent('afar:themechange', { detail: { theme: next } });
            } catch (err) {
                event = document.createEvent('CustomEvent');
                event.initCustomEvent('afar:themechange', false, false, { theme: next });
            }
            document.dispatchEvent(event);
            syncButtons();
        };

        // Delegated so the same handler serves the nav button and the login
        // page button, regardless of where each one is rendered.
        document.addEventListener('click', function (e) {
            var target = e && e.target;
            var btn = target && target.closest ? target.closest('[data-theme-toggle]') : null;
            if (!btn) { return; }
            window.afarSetTheme(current() === 'dark' ? 'light' : 'dark');
        });

        document.addEventListener('DOMContentLoaded', syncButtons);
    })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0,0&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars(url('/css/app.css')) ?>?v=<?= filemtime(BASE_PATH . 'public/css/app.css') ?>">
</head>
<body<?= $isAuthPage ? ' class="login-body"' : '' ?>>
<?php if ($isAuthPage): ?>
<?php else: ?>
<div class="app-shell">
<a class="skip-link" href="#main-content">
    <span class="ms-icon" aria-hidden="true">skip_next</span>Skip to main content
</a>
<?php if ($user): ?>
<nav class="nav-bar" aria-label="Primary">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>" class="brand-mark">AFAR</a>
    <button class="nav-toggle" id="nav-toggle" type="button" aria-controls="nav-links" aria-expanded="false" aria-label="Open navigation">
        <span class="ms-icon" aria-hidden="true">menu</span>
    </button>
        <div class="nav-links" id="nav-links">
            <a href="<?= htmlspecialchars(url('/dashboard')) ?>" title="Dashboard" class="<?= $isActive('/dashboard') ? 'active' : '' ?>" <?= $isActive('/dashboard') ? 'aria-current="page"' : '' ?>><span class="ms-icon" aria-hidden="true">space_dashboard</span><span class="nav-label">Dashboard</span></a>
            <a href="<?= htmlspecialchars(url('/activities')) ?>" title="Activities" class="<?= $isActive('/activities') ? 'active' : '' ?>" <?= $isActive('/activities') ? 'aria-current="page"' : '' ?>><span class="ms-icon" aria-hidden="true">fact_check</span><span class="nav-label">Activities</span></a>
            <a href="<?= htmlspecialchars(url('/playbook')) ?>" title="Playbook" class="<?= $isActive('/playbook') ? 'active' : '' ?>" <?= $isActive('/playbook') ? 'aria-current="page"' : '' ?>><span class="ms-icon" aria-hidden="true">menu_book</span><span class="nav-label">Playbook</span></a>
            <?php if (in_array($user['role_name'], ['Admin', 'Dean', 'SuperAdmin'], true)): ?>
                <a href="<?= htmlspecialchars(url('/reports/annual')) ?>" title="Reports" class="<?= $isActive('/reports') ? 'active' : '' ?>" <?= $isActive('/reports') ? 'aria-current="page"' : '' ?>><span class="ms-icon" aria-hidden="true">assessment</span><span class="nav-label">Reports</span></a>
            <?php endif; ?>
            <?php if (in_array($user['role_name'], ['HOD', 'Admin', 'Dean', 'SuperAdmin'], true)): ?>
                <a href="<?= htmlspecialchars(url('/secretariat')) ?>" title="Secretariat" class="<?= $isActive('/secretariat') ? 'active' : '' ?>" <?= $isActive('/secretariat') ? 'aria-current="page"' : '' ?>><span class="ms-icon" aria-hidden="true">fact_check</span><span class="nav-label">Secretariat</span></a>
            <?php endif; ?>
            <?php if (in_array($user['role_name'], ['HOD', 'Dean', 'Admin', 'HR', 'SuperAdmin'], true)): ?>
                <a href="<?= htmlspecialchars(url('/afar/summary')) ?>" title="AFAR Summary" class="<?= $isActive('/afar') ? 'active' : '' ?>" <?= $isActive('/afar') ? 'aria-current="page"' : '' ?>><span class="ms-icon" aria-hidden="true">assignment</span><span class="nav-label">AFAR Summary</span></a>
            <?php endif; ?>
            <?php if (in_array($user['role_name'], ['Admin', 'SuperAdmin'], true)): ?>
                <?php $adminActive = $isActive('/academic-years') || $isActive('/admin/'); ?>
                <details class="nav-dd" id="admin-dd">
                    <summary class="<?= $adminActive ? 'active' : '' ?>" title="Administration" <?= $adminActive ? 'aria-current="page"' : '' ?>><span class="ms-icon" aria-hidden="true">settings_suggest</span><span class="nav-label">Administration</span><span class="dd-caret" aria-hidden="true">&#9662;</span></summary>
                    <div class="nav-dd-menu" role="menu" aria-label="Administration">
                         <a href="<?= htmlspecialchars(url('/academic-years')) ?>" class="<?= $isActive('/academic-years') ? 'active' : '' ?>" <?= $isActive('/academic-years') ? 'aria-current="page"' : '' ?> role="menuitem"><span class="ms-icon" aria-hidden="true">calendar_month</span>Academic Years</a>
                         <a href="<?= htmlspecialchars(url('/admin/users')) ?>" class="<?= $isActive('/admin/users') ? 'active' : '' ?>" <?= $isActive('/admin/users') ? 'aria-current="page"' : '' ?> role="menuitem"><span class="ms-icon" aria-hidden="true">group</span>Users</a>
                         <a href="<?= htmlspecialchars(url('/admin/departments')) ?>" class="<?= $isActive('/admin/departments') ? 'active' : '' ?>" <?= $isActive('/admin/departments') ? 'aria-current="page"' : '' ?> role="menuitem"><span class="ms-icon" aria-hidden="true">apartment</span>Departments</a>
                         <a href="<?= htmlspecialchars(url('/admin/settings')) ?>" class="<?= $isActive('/admin/settings') ? 'active' : '' ?>" <?= $isActive('/admin/settings') ? 'aria-current="page"' : '' ?> role="menuitem"><span class="ms-icon" aria-hidden="true">tune</span>Settings</a>
                    </div>
                </details>
            <?php endif; ?>
        </div>
        <div class="nav-user">
            <button type="button" class="nav-notif-btn nav-theme-btn" data-theme-toggle aria-label="Switch to dark theme" title="Switch to dark theme">
                <span class="ms-icon" aria-hidden="true">dark_mode</span>
            </button>
            <a href="<?= htmlspecialchars(url('/notifications')) ?>" class="nav-notif-btn" title="Notifications" aria-label="Notifications<?= $unreadCount > 0 ? ' (' . $unreadCount . ' unread)' : '' ?>">
                <span class="ms-icon" aria-hidden="true">notifications</span>
                <?php if ($unreadCount > 0): ?>
                    <span class="nav-notif-badge" aria-hidden="true"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span>
                <?php endif; ?>
            </a>
            <?php
            // Avatar initials for the account chip (first letter of the first
            // two name words), so the bar can drop the full name at narrow
            // widths without losing identity.
            $navNameParts = array_values(array_filter(explode(' ', trim((string)$user['full_name']))));
            $navInitials = '';
            foreach (array_slice($navNameParts, 0, 2) as $navPart) {
                $navInitials .= mb_strtoupper(mb_substr($navPart, 0, 1));
            }
            if ($navInitials === '') { $navInitials = '?'; }
            $navFullName  = (string)$user['full_name'];
            $navRoleLabel = AuthService::roleLabel($user['role_name']);
            ?>
            <details class="nav-dd" id="user-dd">
                <summary class="nav-user-chip" title="<?= htmlspecialchars($navFullName) ?> — <?= htmlspecialchars($navRoleLabel) ?>" aria-haspopup="menu">
                    <span class="nav-avatar" aria-hidden="true"><?= htmlspecialchars($navInitials) ?></span>
                    <span class="nav-user-meta">
                        <span class="nav-user-name"><?= htmlspecialchars($navFullName) ?></span>
                        <span class="role-pill" title="Current role"><?= htmlspecialchars($navRoleLabel) ?></span>
                    </span>
                    <span class="dd-caret" aria-hidden="true">&#9662;</span>
                </summary>
                <div class="nav-dd-menu nav-dd-right" role="menu" aria-label="Account">
                    <div class="dd-head">
                        <span class="dd-head-name"><?= htmlspecialchars($navFullName) ?></span>
                        <span class="dd-head-sub"><?= htmlspecialchars($navRoleLabel) ?></span>
                    </div>
                    <hr class="dd-sep">
                    <a href="<?= htmlspecialchars(url('/profile')) ?>" role="menuitem"><span class="ms-icon" aria-hidden="true">person</span>Profile</a>
                    <a href="<?= htmlspecialchars(url('/logout')) ?>" class="nav-user-logout" role="menuitem"><span class="ms-icon" aria-hidden="true">logout</span>Sign out</a>
                </div>
            </details>
        </div>
</nav>
<?php endif; ?>
<main class="container" id="main-content" tabindex="-1">
<?php
$flashError = $_SESSION['flash_error'] ?? null;
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_error'], $_SESSION['flash_success']);
?>
<?php if ($flashError): ?>
    <div class="flash flash-error" role="alert"><?= htmlspecialchars((string)$flashError) ?></div>
<?php endif; ?>
<?php if ($flashSuccess): ?>
    <div class="flash flash-success" role="status"><?= htmlspecialchars((string)$flashSuccess) ?></div>
<?php endif; ?>
<?php endif; ?>
