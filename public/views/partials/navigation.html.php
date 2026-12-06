<?php

declare(strict_types=1);

$currentUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($currentUri, PHP_URL_PATH) ?: '/';
$userName = $_SESSION['user_name'] ?? '';
$isLoggedIn = is_string($userName) && $userName !== '';
$isAdmin = ($_SESSION['role'] ?? '') === 'ADMIN';
?>
<nav class="site-navigation" aria-label="Nawigacja główna">
    <div class="site-navigation__brand-wrapper">
        <a class="site-navigation__brand" href="/">
            <span class="brand-icon"><i class="fa-solid fa-gears" aria-hidden="true"></i></span>
            <span class="brand-text">AssetFix<span class="brand-accent">.AI</span></span>
        </a>
        <span class="brand-badge">Enterprise EAM / FSM</span>
    </div>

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
                <span class="nav-counter">3</span>
            </a>
        </li>
        <li>
            <a href="/assets" class="<?= (str_starts_with($path, '/assets') ? 'active' : '') ?>">
                <i class="fa-solid fa-industry" aria-hidden="true"></i>
                <span>Park maszynowy</span>
            </a>
        </li>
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
        <?php if ($isAdmin): ?>
        <li>
            <a href="/admin/users" class="<?= ($path === '/admin/users' ? 'active' : '') ?>">
                <i class="fa-solid fa-users-gear" aria-hidden="true"></i>
                <span>Zespół</span>
            </a>
        </li>
        <?php endif; ?>
    </ul>

    <div class="site-navigation__actions">
        <div class="system-status-indicator" title="Status łączności z infrastrukturą CAN-bus i IoT">
            <span class="status-dot"></span>
            <span class="status-label">Baza Poznań • IoT 99.98%</span>
        </div>

        <button class="theme-toggle" type="button" aria-label="Włącz ciemny motyw" aria-pressed="false">
            <span class="theme-toggle__icon" aria-hidden="true">☾</span>
        </button>

        <?php if ($isLoggedIn): ?>
        <a href="/profile" class="user-pill <?= ($path === '/profile' ? 'active' : '') ?>" title="Karta i profil serwisanta">
            <span class="user-pill__avatar"><i class="fa-solid fa-user-gear" aria-hidden="true"></i></span>
            <span class="user-pill__name"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></span>
        </a>
        <a href="/logout" class="user-pill" title="Wyloguj się">
            <span class="user-pill__avatar"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i></span>
            <span class="user-pill__name">Wyloguj</span>
        </a>
        <?php endif; ?>
    </div>
</nav>
<script src="/js/theme.js" defer></script>
