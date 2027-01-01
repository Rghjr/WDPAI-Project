<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'AssetFix AI';
$content = $content ?? '';
$leaflet = $leaflet ?? false;
$styleCssVersion = (string) (@filemtime(__DIR__ . '/../css/style.css') ?: 1);
$mapJsVersion = (string) (@filemtime(__DIR__ . '/../js/map.js') ?: 1);
?>
<!doctype html>
<html lang="<?= htmlspecialchars(currentLanguage(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#fcfcfd">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> | AssetFix AI</title>
    <script>
        (function () {
            const storageKey = 'theme';
            let savedTheme = null;

            try {
                savedTheme = localStorage.getItem(storageKey);
            } catch (error) {
                savedTheme = null;
            }

            const hasSavedTheme = savedTheme === 'light' || savedTheme === 'dark';
            const systemPrefersDark = window.matchMedia(
                '(prefers-color-scheme: dark)'
            ).matches;

            document.documentElement.dataset.theme = hasSavedTheme
                ? savedTheme
                : (systemPrefersDark ? 'dark' : 'light');
        })();
    </script>
    <?php if ($leaflet): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="" defer></script>
    <script src="/js/map.js?v=<?= htmlspecialchars($mapJsVersion, ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <?php endif; ?>
    <link rel="stylesheet" href="/css/style.css?v=<?= htmlspecialchars($styleCssVersion, ENT_QUOTES, 'UTF-8') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/1c520e4603.js" crossorigin="anonymous"></script>
</head>
<body>
    <?php require __DIR__ . '/partials/navigation.html.php'; ?>

    <main id="main-content" class="container">
        <?= $content ?>
    </main>

    <footer class="site-footer container">
        <p>&copy; <?= date('Y') ?> AssetFix AI — <?= htmlspecialchars(t('footer.tagline'), ENT_QUOTES, 'UTF-8') ?></p>
    </footer>
</body>
</html>
