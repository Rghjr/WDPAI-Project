<?php

declare(strict_types=1);
?>
<div class="error-page-container">
        <div class="card-block error-box">
            <div class="error-badge-icon">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
            </div>
            <h1 class="text-2xl font-extrabold mb-sm">404</h1>
            <h2 class="text-lg font-bold mb-md"><?= htmlspecialchars(t('page_title.not_found'), ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="text-muted text-base mb-lg">
                <?= htmlspecialchars(t('not_found.message'), ENT_QUOTES, 'UTF-8') ?>
            </p>
            <a href="/" class="btn-primary btn-full">
                <i class="fa-solid fa-house" aria-hidden="true"></i> <?= htmlspecialchars(t('not_found.back'), ENT_QUOTES, 'UTF-8') ?>
            </a>
        </div>
</div>
