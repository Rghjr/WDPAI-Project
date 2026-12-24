<?php

declare(strict_types=1);

$currentUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($currentUri, PHP_URL_PATH) ?: '/';
$userName = $_SESSION['user_name'] ?? '';
$isLoggedIn = is_string($userName) && $userName !== '';
$isAdmin = ($_SESSION['role'] ?? '') === 'ADMIN';
$isReporter = ($_SESSION['role'] ?? '') === 'REPORTER';
$isAuthScreen = in_array($path, ['/login', '/register', '/forgot-password', '/reset-password'], true);
$showAppNav = $isLoggedIn && !$isAuthScreen;
?>
<nav class="site-navigation" aria-label="Nawigacja główna">
    <div class="site-navigation__brand-wrapper">
        <?php if ($isAuthScreen): ?>
        <span class="site-navigation__brand">
            <span class="brand-icon"><i class="fa-solid fa-gears" aria-hidden="true"></i></span>
            <span class="brand-text">AssetFix<span class="brand-accent">.AI</span></span>
        </span>
        <?php else: ?>
        <a class="site-navigation__brand" href="/">
            <span class="brand-icon"><i class="fa-solid fa-gears" aria-hidden="true"></i></span>
            <span class="brand-text">AssetFix<span class="brand-accent">.AI</span></span>
        </a>
        <span class="brand-badge">Enterprise EAM / FSM</span>
        <?php endif; ?>
    </div>

    <?php if ($showAppNav): ?>
    <ul class="site-navigation__links">
        <li>
            <a href="/" class="<?= ($path === '/' ? 'active' : '') ?>">
                <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
                <span>Pulpit</span>
            </a>
        </li>
        <li>
            <a href="/tickets" class="<?= (str_starts_with($path, '/tickets') && $path !== '/tickets/add' ? 'active' : '') ?>">
                <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i>
                <span>Zgłoszenia</span>
                <span class="nav-counter"><?= (int) ($openTicketCount ?? 0) ?></span>
            </a>
        </li>
        <li>
            <a href="/assets" class="<?= (str_starts_with($path, '/assets') ? 'active' : '') ?>">
                <i class="fa-solid fa-industry" aria-hidden="true"></i>
                <span>Park maszynowy</span>
            </a>
        </li>
        <?php if (!$isReporter): ?>
        <li>
            <a href="/map" class="<?= ($path === '/map' ? 'active' : '') ?>">
                <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                <span>Mapa serwisu</span>
            </a>
        </li>
        <li>
            <a href="/schedule" class="<?= ($path === '/schedule' || $path === '/maintenance' ? 'active' : '') ?>">
                <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                <span>Harmonogramy</span>
            </a>
        </li>
        <li>
            <a href="/diagnostics" class="<?= ($path === '/diagnostics' ? 'active' : '') ?>" title="Centrum Predykcyjnej Analityki AI">
                <i class="fa-solid fa-brain" aria-hidden="true"></i>
                <span>Smart Diagnosis</span>
                <span class="nav-ai-pill">AI</span>
            </a>
        </li>
        <?php endif; ?>
        <?php if ($isAdmin): ?>
        <li>
            <a href="/clients" class="<?= (str_starts_with($path, '/clients') ? 'active' : '') ?>">
                <i class="fa-solid fa-building" aria-hidden="true"></i>
                <span>Firmy</span>
            </a>
        </li>
        <li>
            <a href="/categories" class="<?= (str_starts_with($path, '/categories') ? 'active' : '') ?>">
                <i class="fa-solid fa-tags" aria-hidden="true"></i>
                <span>Kategorie</span>
            </a>
        </li>
        <li>
            <a href="/admin/users" class="<?= ($path === '/admin/users' ? 'active' : '') ?>">
                <i class="fa-solid fa-users-gear" aria-hidden="true"></i>
                <span>Zespół</span>
            </a>
        </li>
        <?php endif; ?>
    </ul>
    <?php endif; ?>

    <div class="site-navigation__actions">
        <button class="theme-toggle" type="button" aria-label="Włącz ciemny motyw" aria-pressed="false">
            <span class="theme-toggle__icon" aria-hidden="true">☾</span>
        </button>

        <?php if ($showAppNav): ?>
        <?php
        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        ?>
        <a href="/profile" class="user-pill <?= ($path === '/profile' ? 'active' : '') ?>" title="Karta i profil serwisanta">
            <span class="user-pill__avatar"><i class="fa-solid fa-user-gear" aria-hidden="true"></i></span>
            <span class="user-pill__name"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></span>
        </a>
        <form method="post" action="/logout" style="display:inline;margin:0;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="user-pill" title="Wyloguj się" style="border:0;cursor:pointer;font:inherit;">
                <span class="user-pill__avatar"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i></span>
                <span class="user-pill__name">Wyloguj</span>
            </button>
        </form>
        <?php endif; ?>
    </div>
</nav>
<script src="/js/theme.js" defer></script>
