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
$currentLanguage = currentLanguage();
$redirectTarget = rawurlencode($currentUri);
?>
<nav class="site-navigation" aria-label="<?= htmlspecialchars(t('nav.aria_main'), ENT_QUOTES, 'UTF-8') ?>">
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
        <span class="brand-badge"><?= htmlspecialchars(t('nav.brand_badge'), ENT_QUOTES, 'UTF-8') ?></span>
        <?php endif; ?>
    </div>

    <?php if ($showAppNav): ?>
    <ul class="site-navigation__links">
        <li>
            <a href="/" class="<?= ($path === '/' ? 'active' : '') ?>">
                <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
                <span><?= htmlspecialchars(t('nav.dashboard'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </li>
        <li>
            <a href="/tickets" class="<?= (str_starts_with($path, '/tickets') && $path !== '/tickets/add' ? 'active' : '') ?>">
                <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i>
                <span><?= htmlspecialchars(t('nav.tickets'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="nav-counter"><?= (int) ($openTicketCount ?? 0) ?></span>
            </a>
        </li>
        <li>
            <a href="/assets" class="<?= (str_starts_with($path, '/assets') ? 'active' : '') ?>">
                <i class="fa-solid fa-industry" aria-hidden="true"></i>
                <span><?= htmlspecialchars(t('nav.assets'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </li>
        <?php if (!$isReporter): ?>
        <li>
            <a href="/map" class="<?= ($path === '/map' ? 'active' : '') ?>">
                <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                <span><?= htmlspecialchars(t('nav.map'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </li>
        <li>
            <a href="/schedule" class="<?= ($path === '/schedule' || $path === '/maintenance' ? 'active' : '') ?>">
                <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                <span><?= htmlspecialchars(t('nav.schedule'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </li>
        <li>
            <a href="/diagnostics" class="<?= ($path === '/diagnostics' ? 'active' : '') ?>" title="<?= htmlspecialchars(t('nav.diagnostics_title'), ENT_QUOTES, 'UTF-8') ?>">
                <i class="fa-solid fa-brain" aria-hidden="true"></i>
                <span><?= htmlspecialchars(t('nav.diagnostics'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="nav-ai-pill">AI</span>
            </a>
        </li>
        <?php endif; ?>
        <?php if ($isAdmin): ?>
        <li>
            <a href="/clients" class="<?= (str_starts_with($path, '/clients') ? 'active' : '') ?>">
                <i class="fa-solid fa-building" aria-hidden="true"></i>
                <span><?= htmlspecialchars(t('nav.clients'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </li>
        <li>
            <a href="/categories" class="<?= (str_starts_with($path, '/categories') ? 'active' : '') ?>">
                <i class="fa-solid fa-tags" aria-hidden="true"></i>
                <span><?= htmlspecialchars(t('nav.categories'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </li>
        <li>
            <a href="/admin/users" class="<?= ($path === '/admin/users' ? 'active' : '') ?>">
                <i class="fa-solid fa-users-gear" aria-hidden="true"></i>
                <span><?= htmlspecialchars(t('nav.team'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </li>
        <?php endif; ?>
    </ul>
    <?php endif; ?>

    <div class="site-navigation__actions">
        <div class="language-switch" role="group" aria-label="<?= htmlspecialchars(t('nav.language_switch'), ENT_QUOTES, 'UTF-8') ?>">
            <?php foreach (supportedLanguages() as $language): ?>
            <a href="/lang/<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>?redirect=<?= htmlspecialchars($redirectTarget, ENT_QUOTES, 'UTF-8') ?>" class="language-switch__link<?= $language === $currentLanguage ? ' active' : '' ?>" lang="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>" hreflang="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>"<?= $language === $currentLanguage ? ' aria-current="true"' : '' ?>>
                <?= htmlspecialchars(strtoupper($language), ENT_QUOTES, 'UTF-8') ?>
            </a>
            <?php endforeach; ?>
        </div>
        <button class="theme-toggle" type="button" aria-label="<?= htmlspecialchars(t('nav.theme_toggle'), ENT_QUOTES, 'UTF-8') ?>" aria-pressed="false" data-label-light="<?= htmlspecialchars(t('nav.theme_mode_light'), ENT_QUOTES, 'UTF-8') ?>" data-label-dark="<?= htmlspecialchars(t('nav.theme_mode_dark'), ENT_QUOTES, 'UTF-8') ?>" data-label-system="<?= htmlspecialchars(t('nav.theme_mode_system'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="theme-toggle__icon" aria-hidden="true">☾</span>
        </button>

        <?php if ($showAppNav): ?>
        <?php
        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        ?>
        <a href="/profile" class="user-pill <?= ($path === '/profile' ? 'active' : '') ?>" title="<?= htmlspecialchars(t('nav.profile_title'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="user-pill__avatar"><i class="fa-solid fa-user-gear" aria-hidden="true"></i></span>
            <span class="user-pill__name"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></span>
        </a>
        <form method="post" action="/logout" class="nav-logout-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="user-pill nav-logout-btn" title="<?= htmlspecialchars(t('nav.logout_title'), ENT_QUOTES, 'UTF-8') ?>">
                <span class="user-pill__avatar"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i></span>
                <span class="user-pill__name"><?= htmlspecialchars(t('nav.logout'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
        </form>
        <?php endif; ?>
    </div>
</nav>
<script src="/js/theme.js" defer></script>
